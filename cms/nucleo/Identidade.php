<?php

declare(strict_types=1);

namespace Cms;

use GdImage;

/**
 * O ícone do site e a imagem de compartilhamento, do módulo Identidade do site (cms/modulos/identidade/).
 *
 * Do ícone publicado saem os tamanhos que os navegadores pedem: 32 (a aba), 180 (a tela do iPhone), 192 e 512
 * (Android), e um favicon.ico de 32. Ficam em uploads/identidade/, com o número da imagem no nome: trocar o
 * ícone muda o endereço, e o navegador não fica com o antigo guardado.
 */
final class Identidade
{
    public const MODULO = 'identidade';
    public const TAMANHOS = [32, 180, 192, 512];
    private const PASTA = 'uploads/identidade';

    /**
     * Para o <head> do site. Sem o módulo, sem ícone publicado ou se algo falhar, os campos vêm vazios e o site
     * usa os arquivos dele.
     *
     * @return array{nome: string, icones: array<int, string>, favicon: string, imagem: array<string, mixed>|null}
     */
    public static function doSite(): array
    {
        $vazio = ['nome' => '', 'icones' => [], 'favicon' => '', 'imagem' => null];
        $modulo = Modulos::um(self::MODULO);
        $item = $modulo ? (Itens::noSite($modulo['tabela'])[0] ?? null) : null;
        if (!$item) {
            return $vazio;
        }
        $icone = (int) ($item['icone'] ?? 0);
        // Gera aqui também: depois de desfazer pelo Registro, ou se a pasta foi apagada, os arquivos voltam
        $temIcones = $icone && (self::existem($icone) || self::gerar($icone));
        $base = Site::base();
        $comBase = static fn (string $caminho): string => $base . $caminho;

        return [
            'nome' => (string) ($item['nome'] ?? ''),
            'icones' => $temIcones ? array_map($comBase, self::icones($icone)) : [],
            'favicon' => $temIcones ? $base . self::favicon($icone) : '',
            'imagem' => Site::imagem((int) ($item['imagem'] ?? 0)),
        ] + $vazio;
    }

    /**
     * Depois de publicar no módulo: gera os tamanhos do ícone que está no ar e apaga os de ícones antigos.
     *
     * @param array<string, mixed> $modulo o que acabou de ser publicado
     */
    public static function depoisDePublicar(array $modulo): void
    {
        if ($modulo['slug'] !== self::MODULO) {
            return;
        }
        $icone = (int) (Itens::noSite($modulo['tabela'])[0]['icone'] ?? 0);
        $ficam = $icone && self::gerar($icone) ? [...array_values(self::icones($icone)), self::favicon($icone)] : [];
        foreach (glob(Config::raiz(self::PASTA) . '/*') ?: [] as $arquivo) {
            if (!in_array(self::PASTA . '/' . basename($arquivo), $ficam, true)) {
                @unlink($arquivo);
            }
        }
    }

    /**
     * Grava os tamanhos e o favicon.ico. Devolve false se não deu, com o motivo no registro de erros do PHP: o
     * conteúdo já foi publicado, e o site continua com os ícones dele.
     */
    public static function gerar(int $icone): bool
    {
        try {
            $original = self::abrir($icone);
            self::criarPasta();
            foreach (self::icones($icone) as $tamanho => $caminho) {
                self::gravarPng(self::quadrado($original, $tamanho), Config::raiz($caminho));
            }
            $png32 = (string) file_get_contents(Config::raiz(self::icones($icone)[32]));
            self::gravar(Config::raiz(self::favicon($icone)), self::ico($png32, 32));

            return true;
        } catch (\Throwable $erro) {
            error_log('cms, ícone do site: ' . $erro->getMessage());

            return false;
        }
    }

    /** @return array<int, string> tamanho => caminho a partir da raiz do site */
    public static function icones(int $icone): array
    {
        $caminho = static fn (int $tamanho): string => self::PASTA . "/icone-$icone-$tamanho.png";
        $caminhos = array_map($caminho, self::TAMANHOS);

        return array_combine(self::TAMANHOS, $caminhos);
    }

    public static function favicon(int $icone): string
    {
        return self::PASTA . "/favicon-$icone.ico";
    }

    /**
     * Um .ico com um PNG dentro, como os navegadores aceitam desde o Windows Vista: o cabeçalho, uma entrada que
     * diz o tamanho e onde a imagem começa, e o PNG inteiro.
     */
    public static function ico(string $png, int $tamanho): string
    {
        $cabecalho = pack('vvv', 0, 1, 1); // reservado, tipo 1 (ícone), uma imagem
        // largura, altura, cores (0: sem paleta), reservado, planos, bits por ponto, tamanho do PNG, onde começa
        $entrada = pack('CCCCvvVV', $tamanho, $tamanho, 0, 0, 1, 32, strlen($png), 6 + 16);

        return $cabecalho . $entrada . $png;
    }

    private static function existem(int $icone): bool
    {
        foreach ([...self::icones($icone), self::favicon($icone)] as $caminho) {
            if (!is_file(Config::raiz($caminho))) {
                return false;
            }
        }

        return true;
    }

    private static function abrir(int $icone): GdImage
    {
        $imagem = Banco::um('cms_imagens', ['id' => $icone]) ?? throw new \RuntimeException("a imagem $icone sumiu");
        $conteudo = (string) @file_get_contents(Config::raiz($imagem['caminho']));
        $aberta = $conteudo !== '' ? @imagecreatefromstring($conteudo) : false;

        return $aberta ?: throw new \RuntimeException("não abriu {$imagem['caminho']}");
    }

    /** O meio da imagem, num quadrado do tamanho pedido. O campo já exige uma imagem quadrada; isto é a garantia. */
    private static function quadrado(GdImage $original, int $tamanho): GdImage
    {
        $lado = min(imagesx($original), imagesy($original));
        $x = intdiv(imagesx($original) - $lado, 2);
        $y = intdiv(imagesy($original) - $lado, 2);
        $quadrado = imagecreatetruecolor($tamanho, $tamanho);
        imagealphablending($quadrado, false); // mantém o fundo transparente
        imagesavealpha($quadrado, true);
        imagecopyresampled($quadrado, $original, 0, 0, $x, $y, $tamanho, $tamanho, $lado, $lado);

        return $quadrado;
    }

    private static function criarPasta(): void
    {
        $pasta = Config::raiz(self::PASTA);
        if (!is_dir($pasta) && !@mkdir($pasta, 0755, true) && !is_dir($pasta)) {
            throw new \RuntimeException('não criou a pasta ' . self::PASTA);
        }
    }

    private static function gravarPng(GdImage $imagem, string $destino): void
    {
        if (!imagepng($imagem, $destino, 9) || !filesize($destino)) {
            throw new \RuntimeException("não gravou $destino");
        }
    }

    private static function gravar(string $destino, string $conteudo): void
    {
        if (@file_put_contents($destino, $conteudo) !== strlen($conteudo)) {
            throw new \RuntimeException("não gravou $destino");
        }
    }
}
