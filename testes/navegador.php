<?php

declare(strict_types=1);

/**
 * Usa o painel como um navegador, com o servidor embutido do PHP.
 * Cada pessoa tem os seus cookies: $navegador->abrir('edu', '?p=inicio') é o Edu abrindo o início.
 */
final class Navegador
{
    private string $endereco;
    /** @var resource */
    private $servidor;
    /** @var array<string, string> pessoa => token dos formulários */
    private array $tokens = [];

    public function __construct(private string $site)
    {
        $this->endereco = self::portaLivre();
        $nada = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
        $saida = ['file', "$site/servidor.log", 'a'];
        $comando = [PHP_BINARY];
        array_push($comando, '-d', "error_log={$this->errosDoPhp()}", '-d', 'display_errors=0');
        array_push($comando, '-d', 'log_errors=1', '-d', 'error_reporting=-1');
        array_push($comando, '-d', 'opcache.enable=0'); // um teste muda um modulo.php e lê logo em seguida
        array_push($comando, '-S', $this->endereco, '-t', $site);
        $this->servidor = proc_open($comando, [['file', $nada, 'r'], $saida, $saida], $canos);
        $this->esperar();
    }

    public function fechar(): void
    {
        proc_terminate($this->servidor);
        proc_close($this->servidor);
    }

    /** @return array{codigo: int, texto: string, destino: string} */
    public function abrir(string $pessoa, string $caminho): array
    {
        return $this->pedir($pessoa, $caminho);
    }

    /**
     * Envia um formulário do painel. O token da última tela aberta vai junto.
     *
     * @param array<string, string|CURLFile> $campos
     * @return array{codigo: int, texto: string, destino: string}
     */
    public function enviar(string $pessoa, string $acao, array $campos = []): array
    {
        return $this->pedir($pessoa, '', $campos + ['acao' => $acao, 'token' => $this->tokens[$pessoa] ?? '']);
    }

    /** A página do site, como um visitante vê. */
    public function site(string $parametros = ''): string
    {
        return (string) file_get_contents("http://$this->endereco/index.php$parametros");
    }

    /** Outra página do site, pelo caminho a partir da raiz: 'alicerce.php'. */
    public function pagina(string $caminho): string
    {
        return (string) file_get_contents("http://$this->endereco/$caminho");
    }

    /** A página do site, como vê quem entrou no painel. */
    public function siteComo(string $pessoa): string
    {
        return $this->pedirEndereco($pessoa, '/index.php')['texto'];
    }

    /** Envia uma imagem do jeito que o JavaScript do painel envia. Devolve o número dela. */
    public function enviarImagem(string $pessoa): string
    {
        $resposta = $this->enviar($pessoa, 'enviar-imagem', ['json' => '1', 'imagem' => $this->arquivo('logo.png')]);

        return self::achar('/"id":(\d+)/', $resposta['texto']);
    }

    public function arquivo(string $nome): CURLFile
    {
        return new CURLFile("$this->site/$nome");
    }

    /** A versão do item que está no formulário, para salvar em cima dela. */
    public function versao(string $pessoa, string $modulo, int $id): string
    {
        $tela = $this->abrir($pessoa, "?p=item&m=$modulo&id=$id")['texto'];

        return self::achar('/name="versao" value="(\d+)"/', $tela);
    }

    /** O código que abre a prévia do site. */
    public function codigoDaPrevia(string $pessoa): string
    {
        $tela = $this->abrir($pessoa, '?p=item&m=banner&id=1')['texto'];

        return self::achar('/previa=([\w-]+)"/', $tela);
    }

    /** Copia os cookies de uma pessoa para outra, como alguém que roubou o acesso. */
    public function copiarCookies(string $de, string $para): void
    {
        copy($this->cookies($de), $this->cookies($para));
    }

    public function errosDoPhp(): string
    {
        return "$this->site/erros.log";
    }

    /** O primeiro grupo da expressão ou, se não achar, vazio. */
    public static function achar(string $expressao, string $texto): string
    {
        return preg_match($expressao, $texto, $achado) ? $achado[1] : '';
    }

    /**
     * @param array<string, string|CURLFile>|null $campos
     * @return array{codigo: int, texto: string, destino: string}
     */
    private function pedir(string $pessoa, string $caminho, ?array $campos = null): array
    {
        return $this->pedirEndereco($pessoa, "/cms/admin/index.php$caminho", $campos);
    }

    /**
     * @param array<string, string|CURLFile>|null $campos
     * @return array{codigo: int, texto: string, destino: string}
     */
    private function pedirEndereco(string $pessoa, string $caminho, ?array $campos = null): array
    {
        $pedido = curl_init("http://$this->endereco$caminho");
        curl_setopt_array($pedido, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_COOKIEJAR => $this->cookies($pessoa),
            CURLOPT_COOKIEFILE => $this->cookies($pessoa),
            CURLOPT_TIMEOUT => 30,
        ]);
        if ($campos !== null) {
            curl_setopt($pedido, CURLOPT_POSTFIELDS, $campos);
        }
        $resposta = (string) curl_exec($pedido);
        $codigo = curl_getinfo($pedido, CURLINFO_RESPONSE_CODE);

        $token = self::achar('/name="token" value="(\w+)"/', $resposta);
        if ($token !== '') {
            $this->tokens[$pessoa] = $token;
        }

        return [
            'codigo' => $codigo,
            'texto' => $resposta,
            'destino' => self::achar('/^Location: (.*?)\r?$/mi', $resposta),
        ];
    }

    private function cookies(string $pessoa): string
    {
        return "$this->site/$pessoa.txt";
    }

    private static function portaLivre(): string
    {
        $soquete = stream_socket_server('tcp://127.0.0.1:0'); // porta 0: o sistema escolhe uma livre
        $endereco = stream_socket_get_name($soquete, false);
        fclose($soquete);

        return $endereco;
    }

    private function esperar(): void
    {
        [$ip, $porta] = explode(':', $this->endereco);
        for ($tentativa = 0; $tentativa < 50; $tentativa++) {
            $conexao = @fsockopen($ip, (int) $porta);
            if ($conexao) {
                fclose($conexao);

                return;
            }
            usleep(100000);
        }
    }
}
