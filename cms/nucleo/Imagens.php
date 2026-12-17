<?php

declare(strict_types=1);

namespace Cms;

use GdImage;

/**
 * Recebe imagens. O arquivo enviado nunca é guardado: a imagem é lida e gravada de novo,
 * o que elimina código e dados escondidos (como a localização das fotos de celular).
 */
final class Imagens
{
    public const MAXIMO_MB = 12;
    public const LARGURAS = [480, 960, 1600];
    /** Para o atributo accept do campo de envio. */
    public const ACEITAS = 'image/jpeg,image/png,image/webp';
    private const LARGURA_MAXIMA = 2400;
    private const PONTOS_MAXIMOS = 50_000_000;
    private const MB = 1024 * 1024;
    private const TIPOS = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];

    /** Posição anotada pela câmera (EXIF) => graus para girar. Algumas posições também são espelhadas. */
    private const GIROS = [3 => 180, 4 => 180, 5 => 270, 6 => 270, 7 => 90, 8 => 90];
    private const ESPELHADAS = [2, 4, 5, 7];

    /**
     * Um item de $_FILES. Devolve o id da imagem.
     *
     * @param array<string, mixed> $arquivo
     */
    public static function receber(array $arquivo): int
    {
        $erro = $arquivo['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($erro === UPLOAD_ERR_NO_FILE) {
            throw new Aviso(t('erro.sem_imagem'));
        }
        if ($erro === UPLOAD_ERR_INI_SIZE || $erro === UPLOAD_ERR_FORM_SIZE) {
            throw new Aviso(t('erro.imagem_hospedagem', (string) ini_get('upload_max_filesize')));
        }
        $temporario = textoOuVazio($arquivo['tmp_name'] ?? '');
        if ($erro !== UPLOAD_ERR_OK || !is_uploaded_file($temporario)) {
            throw new Aviso(t('erro.envio'));
        }

        return self::guardar($temporario, (string) $arquivo['name']);
    }

    /** Grava a imagem e as versões menores. Devolve o id. */
    public static function guardar(string $origem, string $nome): int
    {
        $tipo = self::conferir($origem);
        $imagem = self::encolher(self::abrir($origem, $tipo), self::LARGURA_MAXIMA);
        $base = self::pastaDoMes() . '/' . bin2hex(random_bytes(12));
        try {
            self::gravar($imagem, "$base.$tipo", $tipo);

            return self::cadastrar([
                'nome' => mb_substr(basename(mb_scrub($nome)), 0, 190),
                'caminho' => "$base.$tipo",
                'largura' => imagesx($imagem),
                'altura' => imagesy($imagem),
                'tamanhos' => implode(',', self::gravarVersoes($imagem, $base)),
            ]);
        } catch (\Throwable $erro) {
            self::apagarArquivos(["$base.$tipo", ...self::caminhosDasVersoes($base, self::LARGURAS)]);
            throw $erro;
        }
    }

    public static function apagar(int $id): void
    {
        $imagem = Banco::um('cms_imagens', ['id' => $id]) ?? throw new Aviso(t('erro.imagem_sumiu'));
        Banco::transacao(static function () use ($imagem): void {
            Banco::apagar('cms_imagens', ['id' => $imagem['id']]);
            Registro::anotar('apagou', 'cms_imagens', (int) $imagem['id'], $imagem);
        });
        self::apagarArquivos([$imagem['caminho'], ...array_column(self::versoes($imagem), 'caminho')]);
    }

    /**
     * Versões .webp menores, para o srcset.
     *
     * @param array<string, mixed> $imagem
     * @return list<array{largura: int, caminho: string}>
     */
    public static function versoes(array $imagem): array
    {
        $base = preg_replace('/\.\w+$/', '', $imagem['caminho']);
        $larguras = $imagem['tamanhos'] === '' ? [] : array_map('intval', explode(',', $imagem['tamanhos']));

        return array_map(
            static fn (int $largura, string $caminho): array => ['largura' => $largura, 'caminho' => $caminho],
            $larguras,
            self::caminhosDasVersoes($base, $larguras)
        );
    }

    /** Recusa o que não é imagem ou é grande demais. Devolve a extensão certa, pelo conteúdo do arquivo. */
    private static function conferir(string $origem): string
    {
        if (filesize($origem) > self::MAXIMO_MB * self::MB) {
            throw new Aviso(t('erro.imagem_peso', self::MAXIMO_MB));
        }
        [$largura, $altura, $formato] = @getimagesize($origem) ?: [0, 0, 0];
        $tipo = self::TIPOS[$formato] ?? throw new Aviso(t('erro.imagem_tipo'));
        $pontos = $largura * $altura;
        if ($pontos > self::PONTOS_MAXIMOS || !self::cabeNaMemoria($pontos)) {
            throw new Aviso(t('erro.imagem_dimensoes', $largura, $altura));
        }

        return $tipo;
    }

    /** Uma pasta por mês, para nenhuma ficar com arquivos demais. */
    private static function pastaDoMes(): string
    {
        $pasta = 'uploads/' . date('Y/m');
        $caminho = Config::raiz($pasta);
        if (!is_dir($caminho) && !@mkdir($caminho, 0755, true) && !is_dir($caminho)) {
            throw new Aviso(t('erro.uploads'));
        }

        return $pasta;
    }

    /** @return list<int> as larguras gravadas: só as menores do que a original */
    private static function gravarVersoes(GdImage $imagem, string $base): array
    {
        if (!function_exists('imagewebp')) {
            return []; // a hospedagem não grava WebP: o site usa só a original
        }
        $menores = array_filter(self::LARGURAS, static fn (int $largura): bool => $largura < imagesx($imagem));
        foreach ($menores as $largura) {
            self::gravar(self::encolher($imagem, $largura), "$base-$largura.webp", 'webp');
        }

        return array_values($menores);
    }

    /**
     * @param list<int> $larguras
     * @return list<string>
     */
    private static function caminhosDasVersoes(string $base, array $larguras): array
    {
        return array_map(static fn (int $largura): string => "$base-$largura.webp", $larguras);
    }

    /** @param array<string, mixed> $dados */
    private static function cadastrar(array $dados): int
    {
        $usuario = Sessao::usuario();
        $dados += ['usuario_id' => $usuario ? (int) $usuario['id'] : null, 'criado_em' => agora()];

        return Banco::transacao(static function () use ($dados): int {
            $id = Banco::inserir('cms_imagens', $dados);
            Registro::anotar('enviou', 'cms_imagens', $id, null, $dados);

            return $id;
        });
    }

    private static function abrir(string $origem, string $tipo): GdImage
    {
        $imagem = match ($tipo) {
            'jpg' => @imagecreatefromjpeg($origem),
            'png' => @imagecreatefrompng($origem),
            default => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($origem) : false,
        };
        if (!$imagem) {
            throw new Aviso(t('erro.imagem_ler'));
        }
        if (!imageistruecolor($imagem)) {
            imagepalettetotruecolor($imagem);
        }

        return $tipo === 'jpg' ? self::endireitar($imagem, $origem) : $imagem;
    }

    /** Celulares gravam a foto deitada e anotam a rotação à parte (EXIF). */
    private static function endireitar(GdImage $imagem, string $origem): GdImage
    {
        $exif = function_exists('exif_read_data') ? @exif_read_data($origem) : [];
        $posicao = (int) ($exif['Orientation'] ?? 1);
        $giro = self::GIROS[$posicao] ?? 0;
        if ($giro) {
            $imagem = imagerotate($imagem, $giro, 0) ?: $imagem;
        }
        if (in_array($posicao, self::ESPELHADAS, true)) {
            imageflip($imagem, IMG_FLIP_HORIZONTAL);
        }

        return $imagem;
    }

    private static function encolher(GdImage $imagem, int $largura): GdImage
    {
        $larguraAtual = imagesx($imagem);
        $alturaAtual = imagesy($imagem);
        if ($larguraAtual <= $largura) {
            return $imagem;
        }
        $altura = max(1, (int) round($alturaAtual * $largura / $larguraAtual));
        $nova = imagecreatetruecolor($largura, $altura);
        imagealphablending($nova, false); // mantém o fundo transparente
        imagecopyresampled($nova, $imagem, 0, 0, 0, 0, $largura, $altura, $larguraAtual, $alturaAtual);

        return $nova;
    }

    private static function gravar(GdImage $imagem, string $caminho, string $tipo): void
    {
        imagesavealpha($imagem, true);
        $destino = Config::raiz($caminho);
        $certo = match ($tipo) {
            'jpg' => imagejpeg($imagem, $destino, 85),
            'png' => imagepng($imagem, $destino, 7),
            default => imagewebp($imagem, $destino, 80),
        };
        if (!$certo || !filesize($destino)) {
            throw new Aviso(t('erro.imagem_gravar'));
        }
    }

    /** @param list<string> $caminhos */
    private static function apagarArquivos(array $caminhos): void
    {
        foreach ($caminhos as $caminho) {
            @unlink(Config::raiz($caminho));
        }
    }

    /** Uma foto aberta ocupa muito mais memória do que o arquivo. Sem esta conta, o PHP pararia no meio. */
    private static function cabeNaMemoria(int $pontos): bool
    {
        // 10 bytes por ponto, para a original e a cópia girada, e 32 MB de folga
        $precisa = memory_get_usage() + $pontos * 10 + 32 * self::MB;
        $limite = bytes((string) ini_get('memory_limit'));
        if ($limite > 0 && $precisa > $limite) {
            @ini_set('memory_limit', (string) $precisa);
            $limite = bytes((string) ini_get('memory_limit'));
        }

        return $limite <= 0 || $precisa <= $limite;
    }
}
