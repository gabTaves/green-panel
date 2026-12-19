<?php

declare(strict_types=1);

namespace Cms\Telas;

use Cms\Banco;
use Cms\Datas;
use Cms\Idiomas;
use Cms\ItensDoModulo;
use Cms\Modulos;
use Cms\Telas;

use function Cms\pedido;
use function Cms\t;

/** As listas: os itens de um módulo, os módulos de um grupo e as listas longas, divididas em páginas. */
final class Lista
{
    /**
     * @param array<string, mixed> $modulo
     * @return array<string, mixed>
     */
    public static function modulo(array $modulo): array
    {
        $itens = ItensDoModulo::itens($modulo);
        $ordenavel = !$modulo['datas'];

        return [
            'titulo' => $modulo['nome'],
            'modulo' => $modulo,
            'ordenavel' => $ordenavel,
            'dica' => trim($modulo['dica'] . ' ' . ($ordenavel ? t('texto.ordenar') : '')),
            'pendentes' => self::pendentes($itens),
            'linhas' => array_map(static fn (array $item): array => self::linha($modulo, $item), $itens),
        ];
    }

    /**
     * A lista dos módulos de um grupo, como as páginas do site.
     *
     * @return array<string, mixed>
     */
    public static function grupo(string $endereco): array
    {
        $modulos = Modulos::doGrupo($endereco); // o Painel já conferiu que existe
        $linhas = [];
        foreach ($modulos as $slug => $modulo) {
            $item = ItensDoModulo::itens($modulo)[0] ?? null;
            $nuncaPreenchido = ['pendente', t('texto.falta_preencher')];
            $linhas[] = [
                'endereco' => Telas::endereco($slug),
                'nome' => $modulo['nome'],
                'icone' => $modulo['icone'],
                'situacao' => $item ? ItensDoModulo::situacao($item, $modulo) : $nuncaPreenchido,
                'conteudos' => array_values(array_map(
                    static fn (array $dentro): string => $dentro['nome'],
                    array_filter(Modulos::doUsuario(), static fn (array $outro): bool => $outro['dentro'] === $slug),
                )),
            ];
        }

        return ['titulo' => reset($modulos)['grupo'], 'linhas' => $linhas];
    }

    /**
     * Uma página de uma lista longa, do mais novo para o mais antigo.
     *
     * @param array<string, mixed> $onde
     * @return array{linhas: list<array<string, mixed>>, pagina: int, paginas: int}
     */
    public static function pagina(string $tabela, int $porPagina, array $onde = []): array
    {
        $paginas = max(1, (int) ceil(Banco::contar($tabela, $onde) / $porPagina));
        $pagina = min(max(1, (int) pedido('pagina')), $paginas);

        return [
            'linhas' => Banco::buscar($tabela, $onde, 'id desc', $porPagina, ($pagina - 1) * $porPagina),
            'pagina' => $pagina,
            'paginas' => $paginas,
        ];
    }

    /** @param list<array<string, mixed>> $itens */
    public static function pendentes(array $itens): int
    {
        return count(array_filter($itens, static fn (array $item): bool => $item['pendente']));
    }

    /**
     * Um item na lista do módulo.
     *
     * @param array<string, mixed> $modulo
     * @param array<string, mixed> $item
     * @return array<string, mixed>
     */
    private static function linha(array $modulo, array $item): array
    {
        $datas = array_map(static fn (string $campo): string => (string) $item[$campo], $modulo['datas']);
        $id = (int) $item['id'];

        return [
            'id' => $id,
            'endereco' => Telas::endereco($modulo['slug'], $id),
            'nome' => ItensDoModulo::nomeDoItem($modulo, $item),
            'periodo' => $datas ? Datas::periodo($datas[0], $datas[1], Idiomas::padrao()) : '',
            'foto' => ItensDoModulo::fotoDoItem($modulo, $item),
            'situacao' => ItensDoModulo::situacao($item, $modulo),
            'atalho' => self::atalho($modulo, $item),
        ];
    }

    /**
     * O botão que liga ou desliga um campo direto na lista. Um item marcado para apagar não tem.
     *
     * @param array<string, mixed> $modulo
     * @param array<string, mixed> $item
     * @return array{acao: string, botao: string, estado: string}|null
     */
    private static function atalho(array $modulo, array $item): ?array
    {
        $atalho = $modulo['atalho'];
        if (!$atalho || $item['remover']) {
            return null;
        }
        $ligado = (bool) $item[$atalho['campo']];
        $acao = $ligado ? 'desligar' : 'ligar';

        return [
            'acao' => $acao,
            'botao' => $atalho[$acao],
            'estado' => $ligado ? '' : $atalho['desligado'],
        ];
    }
}
