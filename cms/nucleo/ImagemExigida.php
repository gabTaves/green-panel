<?php

declare(strict_types=1);

namespace Cms;

/**
 * Exigências de um campo de imagem, para o que vai a um lugar com tamanho certo, como o ícone do site:
 *
 *   'minimo' => [512, 512]      pelo menos essa largura e essa altura
 *   'quadrada' => true          largura igual à altura
 *   'formatos' => ['png', 'jpg'] só esses formatos (o painel aceita JPG, PNG e WebP; SVG nunca)
 *
 * Confere a imagem já guardada, porque a pessoa também pode escolher uma que já estava em Imagens.
 */
final class ImagemExigida
{
    private const NOMES_DOS_FORMATOS = ['jpg' => 'JPG', 'png' => 'PNG', 'webp' => 'WebP'];

    /** @param array<string, mixed> $campo */
    public static function conferir(int $id, array $campo): void
    {
        $imagem = Banco::um('cms_imagens', ['id' => $id]);
        if (!$imagem) {
            return; // ValoresDosCampos já trocou um número que não existe por vazio
        }
        self::conferirFormato((string) $imagem['caminho'], $campo);
        $largura = (int) $imagem['largura'];
        $altura = (int) $imagem['altura'];
        if (!empty($campo['quadrada']) && $largura !== $altura) {
            throw new Aviso(t('erro.imagem_quadrada', $campo['rotulo'], $largura, $altura));
        }
        [$larguraMinima, $alturaMinima] = $campo['minimo'] ?? [0, 0];
        if ($largura < $larguraMinima || $altura < $alturaMinima) {
            $tamanhos = [$larguraMinima, $alturaMinima, $largura, $altura];
            throw new Aviso(t('erro.imagem_pequena', $campo['rotulo'], ...$tamanhos));
        }
    }

    /** @param array<string, mixed> $campo */
    private static function conferirFormato(string $caminho, array $campo): void
    {
        $aceitos = $campo['formatos'] ?? [];
        $formato = strtolower(pathinfo($caminho, PATHINFO_EXTENSION));
        if (!$aceitos || in_array($formato, $aceitos, true)) {
            return;
        }
        $nome = static fn (string $aceito): string => self::NOMES_DOS_FORMATOS[$aceito] ?? $aceito;

        throw new Aviso(t('erro.imagem_formato', $campo['rotulo'], implode(' ou ', array_map($nome, $aceitos))));
    }
}
