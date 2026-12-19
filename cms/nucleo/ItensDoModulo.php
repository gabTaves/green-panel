<?php

declare(strict_types=1);

namespace Cms;

/** Os itens de um módulo como o painel mostra: a situação, a ordem, o nome, a foto e as imagens de cada campo. */
final class ItensDoModulo
{
    /**
     * Como o item está agora: código para o visual e texto para a pessoa.
     *
     * @param array<string, mixed> $item como vem de Itens::noPainel()
     * @param array<string, mixed> $modulo
     * @return array{string, string}
     */
    public static function situacao(array $item, array $modulo): array
    {
        $hoje = date('Y-m-d');
        $de = $item['de'] ?? '';
        $ate = $item['ate'] ?? '';
        $dia = static fn (string $data): string => date(t('formato.data'), (int) strtotime($data));

        return match (true) {
            (bool) $item['remover'] => ['pendente', t('situacao.apagar')],
            !$item['publicado'] => ['pendente', t('situacao.rascunho')],
            $item['pendente'] => ['pendente', t('situacao.alterado')],
            isset($item['ativo']) && !$item['ativo'] => ['fora', t('situacao.oculto')],
            self::passou($modulo, $item) => ['fora', t('situacao.passou')],
            $de && $de > $hoje => ['agendado', t('situacao.agendado', $dia($de))],
            $ate && $ate < $hoje => ['fora', t('situacao.encerrado', $dia($ate))],
            default => ['no-ar', t('situacao.no_ar')],
        };
    }

    /**
     * Os itens como aparecem no painel. Com datas, primeiro o que vem aí e no fim o que já passou.
     *
     * @param array<string, mixed> $modulo
     * @return list<array<string, mixed>>
     */
    public static function itens(array $modulo): array
    {
        $itens = Itens::noPainel($modulo['tabela'], self::ordem($modulo));
        $passados = array_filter($itens, static fn (array $item): bool => self::passou($modulo, $item));
        $proximos = array_diff_key($itens, $passados);

        return [...$proximos, ...array_reverse($passados)];
    }

    /**
     * A coluna que ordena os itens: a data ou a posição escolhida no painel.
     *
     * @param array<string, mixed> $modulo
     */
    public static function ordem(array $modulo): string
    {
        return $modulo['datas'][0] ?? 'ordem';
    }

    /**
     * Diz se o item, num módulo com datas, terminou antes de hoje.
     *
     * @param array<string, mixed> $modulo
     * @param array<string, mixed> $item
     */
    public static function passou(array $modulo, array $item): bool
    {
        if (!$modulo['datas']) {
            return false;
        }
        [$inicio, $fim] = $modulo['datas'];
        $ultimoDia = ($item[$fim] ?? '') ?: ($item[$inicio] ?? '');

        return $ultimoDia !== '' && $ultimoDia < date('Y-m-d');
    }

    /**
     * Nome do item para listas e títulos, no idioma principal. Com vários campos, vale o primeiro preenchido.
     *
     * @param array<string, mixed> $modulo
     * @param array<string, mixed> $item
     */
    public static function nomeDoItem(array $modulo, array $item): string
    {
        foreach ((array) $modulo['titulo'] as $campo) {
            $valor = (string) ($item[$campo] ?? '');
            $traduzir = !empty($modulo['campos'][$campo]['traduzir']);
            $nome = $traduzir ? Idiomas::texto($valor, Idiomas::padrao()) : $valor;
            if ($nome !== '') {
                return $nome;
            }
        }

        return t('texto.sem_titulo');
    }

    /**
     * A foto grande do item nas listas. De um campo com várias, a primeira.
     *
     * @param array<string, mixed> $modulo
     * @param array<string, mixed> $item
     * @return array<string, mixed>|null
     */
    public static function fotoDoItem(array $modulo, array $item): ?array
    {
        if ($modulo['foto'] === '') {
            return null;
        }
        $imagens = self::imagensDoCampo($modulo['campos'][$modulo['foto']], $item[$modulo['foto']] ?? null);

        return Site::imagem($imagens[0] ?? 0);
    }

    /**
     * Os números das imagens guardadas num campo. Nos tipos que não são de imagem, vem vazio.
     *
     * @param array<string, mixed> $campo
     * @return list<int>
     */
    public static function imagensDoCampo(array $campo, mixed $valor): array
    {
        return match ($campo['tipo']) {
            'imagem' => [(int) $valor],
            'imagens' => array_column(Fotos::abrir($valor), 'id'),
            default => [],
        };
    }
}
