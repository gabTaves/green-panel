<?php

declare(strict_types=1);

namespace Cms;

/**
 * O cms/versao.json: a versão, os contratos que o painel cumpre (Config::CONTRATO e Config::CONTRATO_MINIMO) e o
 * resumo (hash) de cada arquivo de cms/. Ele é gerado a cada versão com composer versao, e o teste confere que
 * está em dia.
 *
 * Com ele, o npm run painel do Alicerce sabe se alguém mudou um arquivo de cms/ à mão, e a tela Módulos avisa
 * quando a subida por FTP ficou pela metade: arquivo que falta, que sobra ou que é diferente.
 */
final class Versao
{
    public const ARQUIVO = 'cms/versao.json';
    /** Ficam de fora: o próprio arquivo, a licença que o Alicerce copia e o config.php de um site antigo. */
    private const IGNORADOS = ['cms/versao.json', 'cms/LICENSE', 'cms/config.php'];
    /** Nos outros, a quebra de linha conta como \n: o FTP no modo texto pode trocar por \r\n. */
    private const BINARIOS = ['png', 'jpg', 'jpeg', 'webp', 'gif', 'ico', 'woff', 'woff2', 'ttf', 'eot', 'zip'];

    /** @var array{versao: string, contrato: int, contrato_minimo: int, arquivos: array<string, string>}|false|null */
    private static array|false|null $lido = null;

    /**
     * O cms/versao.json de uma pasta do painel, pronto para gravar.
     *
     * @return array{versao: string, contrato: int, contrato_minimo: int, arquivos: array<string, string>}
     */
    public static function gerar(string $raiz): array
    {
        $arquivos = [];
        foreach (self::arquivosDeCms($raiz) as $caminho) {
            if (!in_array($caminho, self::IGNORADOS, true)) {
                $arquivos[$caminho] = self::resumo("$raiz/$caminho");
            }
        }

        return [
            'versao' => Config::VERSAO,
            'contrato' => Config::CONTRATO,
            'contrato_minimo' => Config::CONTRATO_MINIMO,
            'arquivos' => $arquivos,
        ];
    }

    /**
     * O texto do arquivo, como o composer versao grava.
     *
     * @param array{versao: string, contrato: int, arquivos: array<string, string>} $versao
     */
    public static function emJson(array $versao): string
    {
        return json_encode($versao, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
    }

    /** O sha256 do arquivo, com a quebra de linha dos textos sempre \n. */
    public static function resumo(string $arquivo): string
    {
        $conteudo = (string) file_get_contents($arquivo);
        $binario = in_array(strtolower(pathinfo($arquivo, PATHINFO_EXTENSION)), self::BINARIOS, true);

        return hash('sha256', $binario ? $conteudo : str_replace("\r\n", "\n", $conteudo));
    }

    /**
     * O cms/versao.json deste site. Null quando ele não existe ou não abre, como num painel de antes da 0.20.0.
     *
     * @return array{versao: string, contrato: int, arquivos: array<string, string>}|null
     */
    public static function doPainel(): ?array
    {
        if (self::$lido === null) {
            $texto = @file_get_contents(Config::raiz(self::ARQUIVO));
            $dados = $texto === false ? null : json_decode($texto, true);
            self::$lido = is_array($dados) && is_array($dados['arquivos'] ?? null) ? $dados : false;
        }

        return self::$lido ?: null;
    }

    /** @return list<string>|null os módulos que vieram com o painel. Null sem o cms/versao.json */
    public static function modulosDoPainel(): ?array
    {
        $versao = self::doPainel();
        if ($versao === null) {
            return null;
        }
        $modulos = [];
        foreach (array_keys($versao['arquivos']) as $caminho) {
            if (preg_match('#^cms/modulos/([^/]+)/#', $caminho, $achado)) {
                $modulos[$achado[1]] = true;
            }
        }

        return array_keys($modulos);
    }

    /**
     * Compara os arquivos de cms/ com o cms/versao.json. O que é do site e ainda está em cms/ (Lugares::antigos())
     * não conta como sobra: tem aviso próprio.
     *
     * @return array{faltam: list<string>, sobram: list<string>, diferem: list<string>}|null null sem o versao.json
     */
    public static function conferir(): ?array
    {
        $esperados = self::doPainel()['arquivos'] ?? null;
        if ($esperados === null) {
            return null;
        }
        $doSite = Lugares::antigos();
        $ehDoSite = static function (string $caminho) use ($doSite): bool {
            foreach ($doSite as $antigo) {
                if ($caminho === $antigo || str_starts_with($caminho, "$antigo/")) {
                    return true;
                }
            }

            return false;
        };
        $resultado = ['faltam' => [], 'sobram' => [], 'diferem' => []];
        $noServidor = array_filter(
            self::arquivosDeCms(Config::raiz()),
            static fn (string $caminho): bool => !in_array($caminho, self::IGNORADOS, true) && !$ehDoSite($caminho)
        );
        foreach ($noServidor as $caminho) {
            if (!isset($esperados[$caminho])) {
                $resultado['sobram'][] = $caminho;
            } elseif (self::resumo(Config::raiz($caminho)) !== $esperados[$caminho]) {
                $resultado['diferem'][] = $caminho;
            }
        }
        $resultado['faltam'] = array_values(array_diff(array_keys($esperados), $noServidor));

        return $resultado;
    }

    /** Para os testes, que trocam o arquivo no meio. */
    public static function esquecer(): void
    {
        self::$lido = null;
    }

    /** @return list<string> todos os arquivos de cms/, a partir da raiz, em ordem */
    private static function arquivosDeCms(string $raiz): array
    {
        $pasta = "$raiz/cms";
        if (!is_dir($pasta)) {
            return [];
        }
        $caminhos = [];
        $dentro = new \RecursiveDirectoryIterator($pasta, \FilesystemIterator::SKIP_DOTS);
        $todos = new \RecursiveIteratorIterator($dentro);
        foreach ($todos as $arquivo) {
            $caminhos[] = 'cms/' . str_replace('\\', '/', substr($arquivo->getPathname(), strlen($pasta) + 1));
        }
        sort($caminhos);

        return $caminhos;
    }
}
