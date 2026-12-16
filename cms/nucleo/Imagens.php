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
    private const LARGURA_MAXIMA = 2400;
    private const PONTOS_MAXIMOS = 50_000_000;
    private const TIPOS = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];

    /**
     * Um item de $_FILES. Devolve o id da imagem.
     *
     * @param array<string, mixed> $arquivo
     */
    public static function receber(array $arquivo): int
    {
        $erro = $arquivo['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($erro === UPLOAD_ERR_NO_FILE) {
            throw new Aviso('Escolha uma imagem.');
        }
        if ($erro === UPLOAD_ERR_INI_SIZE || $erro === UPLOAD_ERR_FORM_SIZE) {
            throw new Aviso('A imagem é maior do que a hospedagem aceita (' . ini_get('upload_max_filesize') . ').');
        }
        if ($erro !== UPLOAD_ERR_OK || !is_string($arquivo['tmp_name']) || !is_uploaded_file($arquivo['tmp_name'])) {
            throw new Aviso('O envio falhou. Tente de novo.');
        }

        return self::guardar($arquivo['tmp_name'], (string) $arquivo['name']);
    }

    /** Grava a imagem e as versões menores. Devolve o id. */
    public static function guardar(string $origem, string $nome): int
    {
        if (filesize($origem) > self::MAXIMO_MB * 1048576) {
            throw new Aviso('A imagem precisa ter até ' . self::MAXIMO_MB . ' MB.');
        }
        $info = @getimagesize($origem); // olha o conteúdo, não a extensão
        $tipo = $info ? (self::TIPOS[$info[2]] ?? null) : null;
        if (!$tipo) {
            throw new Aviso('Envie uma imagem JPG, PNG ou WebP.');
        }
        $pontos = $info[0] * $info[1];
        if ($pontos > self::PONTOS_MAXIMOS || !self::cabeNaMemoria($pontos)) {
            throw new Aviso("A imagem tem dimensões grandes demais ({$info[0]} x {$info[1]}). Reduza e envie de novo.");
        }

        $imagem = self::encolher(self::abrir($origem, $tipo), self::LARGURA_MAXIMA);
        $pasta = 'uploads/' . date('Y/m');
        if (!is_dir(Config::raiz($pasta)) && !@mkdir(Config::raiz($pasta), 0755, true) && !is_dir(Config::raiz($pasta))) {
            throw new Aviso('Sem permissão de escrita na pasta uploads/.');
        }
        $base = $pasta . '/' . bin2hex(random_bytes(12));
        $criados = ["$base.$tipo"];
        try {
            self::gravar($imagem, "$base.$tipo", $tipo);
            $tamanhos = [];
            foreach (function_exists('imagewebp') ? self::LARGURAS : [] as $largura) {
                if ($largura < imagesx($imagem)) {
                    $criados[] = "$base-$largura.webp";
                    self::gravar(self::encolher($imagem, $largura), "$base-$largura.webp", 'webp');
                    $tamanhos[] = $largura;
                }
            }
            $usuario = Sessao::usuario();
            $dados = [
                'nome' => mb_substr(basename(mb_scrub($nome)), 0, 190),
                'caminho' => "$base.$tipo",
                'largura' => imagesx($imagem),
                'altura' => imagesy($imagem),
                'tamanhos' => implode(',', $tamanhos),
                'usuario_id' => $usuario ? (int) $usuario['id'] : null,
                'criado_em' => agora(),
            ];

            return Banco::transacao(static function () use ($dados): int {
                $id = Banco::inserir('cms_imagens', $dados);
                Registro::anotar('enviou', 'cms_imagens', $id, null, $dados);

                return $id;
            });
        } catch (\Throwable $erro) {
            self::apagarArquivos($criados);
            throw $erro;
        }
    }

    public static function apagar(int $id): void
    {
        $imagem = Banco::um('cms_imagens', ['id' => $id]) ?? throw new Aviso('Esta imagem não existe mais.');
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

        return array_map(
            static fn (string $largura): array => ['largura' => (int) $largura, 'caminho' => "$base-$largura.webp"],
            $imagem['tamanhos'] === '' ? [] : explode(',', $imagem['tamanhos'])
        );
    }

    private static function abrir(string $origem, string $tipo): GdImage
    {
        $imagem = match ($tipo) {
            'jpg' => @imagecreatefromjpeg($origem),
            'png' => @imagecreatefrompng($origem),
            default => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($origem) : false,
        };
        if (!$imagem) {
            throw new Aviso('Não foi possível ler esta imagem. Ela pode estar danificada ou ser animada.');
        }
        if (!imageistruecolor($imagem)) {
            imagepalettetotruecolor($imagem);
        }

        return $tipo === 'jpg' ? self::endireitar($imagem, $origem) : $imagem;
    }

    /** Celulares gravam a foto deitada e anotam a rotação à parte (EXIF). */
    private static function endireitar(GdImage $imagem, string $origem): GdImage
    {
        $posicao = function_exists('exif_read_data') ? (int) (@exif_read_data($origem)['Orientation'] ?? 1) : 1;
        $giro = [3 => 180, 4 => 180, 5 => 270, 6 => 270, 7 => 90, 8 => 90][$posicao] ?? 0;
        if ($giro) {
            $imagem = imagerotate($imagem, $giro, 0) ?: $imagem;
        }
        if (in_array($posicao, [2, 4, 5, 7], true)) {
            imageflip($imagem, IMG_FLIP_HORIZONTAL);
        }

        return $imagem;
    }

    private static function encolher(GdImage $imagem, int $largura): GdImage
    {
        if (imagesx($imagem) <= $largura) {
            return $imagem;
        }
        $altura = max(1, (int) round(imagesy($imagem) * $largura / imagesx($imagem)));
        $nova = imagecreatetruecolor($largura, $altura);
        imagealphablending($nova, false); // mantém o fundo transparente
        imagecopyresampled($nova, $imagem, 0, 0, 0, 0, $largura, $altura, imagesx($imagem), imagesy($imagem));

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
            throw new Aviso('Não foi possível gravar a imagem. Verifique o espaço e a permissão da pasta uploads/.');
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
        $precisa = memory_get_usage() + $pontos * 10 + 32 * 1048576; // a original e a cópia girada
        $limite = bytes((string) ini_get('memory_limit'));
        if ($limite > 0 && $precisa > $limite) {
            @ini_set('memory_limit', (string) $precisa);
            $limite = bytes((string) ini_get('memory_limit'));
        }

        return $limite <= 0 || $precisa <= $limite;
    }
}
