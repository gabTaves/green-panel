<?php

declare(strict_types=1);

namespace Cms;

/**
 * O campo de várias fotos. O banco guarda uma lista em JSON, na ordem em que aparecem:
 * [{"id": 12, "legenda": "{...}"}]. A legenda tem todos os idiomas: veja Idiomas.
 */
final class Fotos
{
    public const MAXIMO = 100;
    public const LEGENDA_MAXIMA = 160;

    /** @return list<array{id: int, legenda: string}> */
    public static function abrir(?string $guardado): array
    {
        return deJson($guardado);
    }

    /**
     * As fotos que vieram no formulário, na ordem em que estão nele, sem repetidas nem inexistentes.
     *
     * @param mixed $enviadas cada uma com id, legenda[idioma] e, para sair, tirar
     * @param string|null $atual o que estava guardado, para manter as legendas em outros idiomas
     */
    public static function doFormulario(mixed $enviadas, ?string $atual): string
    {
        $enviadas = array_filter(is_array($enviadas) ? $enviadas : [], 'is_array');
        $idDaFoto = static fn (array $foto): int => (int) textoOuVazio($foto['id'] ?? '');

        $ids = array_unique(array_map($idDaFoto, $enviadas));
        $existem = array_column(Banco::buscar('cms_imagens', ['id' => $ids]), 'id');
        $legendas = array_column(self::abrir($atual), 'legenda', 'id');

        $fotos = [];
        foreach ($enviadas as $foto) {
            $id = $idDaFoto($foto);
            $vale = in_array($id, array_map('intval', $existem), true) && empty($foto['tirar']);
            if ($vale && !isset($fotos[$id])) {
                $legenda = self::legenda($foto['legenda'] ?? []);
                $fotos[$id] = ['id' => $id, 'legenda' => Idiomas::juntar($legenda, $legendas[$id] ?? null)];
            }
        }

        return self::guardar(array_values($fotos));
    }

    /**
     * Soma as fotos enviadas junto com o formulário, que é como chegam quando não há JavaScript.
     *
     * @param array<string, mixed> $arquivos o campo em $_FILES, com vários arquivos
     */
    public static function acrescentar(string $guardado, array $arquivos, int $maximo): string
    {
        $fotos = self::abrir($guardado);
        $erros = is_array($arquivos['error'] ?? null) ? $arquivos['error'] : [];
        $novas = array_keys(array_filter($erros, static fn (int $erro): bool => $erro !== UPLOAD_ERR_NO_FILE));

        if (count($fotos) + count($novas) > $maximo) {
            throw new Aviso(t('erro.fotos_demais', $maximo));
        }
        foreach ($novas as $posicao) {
            // O PHP agrupa por informação (todos os nomes, todos os tamanhos...): aqui volta a ser um arquivo só
            $arquivo = array_map(static fn (array $valores): mixed => $valores[$posicao] ?? null, $arquivos);
            $fotos[] = ['id' => Imagens::receber($arquivo), 'legenda' => '{}'];
        }

        return self::guardar($fotos);
    }

    /** @param list<array{id: int, legenda: string}> $fotos */
    private static function guardar(array $fotos): string
    {
        return $fotos ? paraJson($fotos) : '';
    }

    /** @return array<string, string> */
    private static function legenda(mixed $enviada): array
    {
        return array_map(
            static fn (mixed $texto): string => Campos::limpar($texto, self::LEGENDA_MAXIMA),
            is_array($enviada) ? $enviada : []
        );
    }
}
