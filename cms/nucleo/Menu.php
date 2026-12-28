<?php

declare(strict_types=1);

namespace Cms;

/**
 * O menu da lateral do painel: Início, Conteúdo e, para o administrador, Site e Administração. A moldura de todas
 * as telas (cms/admin/telas/_base.php) mostra o que Menu::grupos() devolve.
 */
final class Menu
{
    /**
     * Os links da lateral, separados por assunto. O editor só tem o início e o conteúdo.
     *
     * @return list<array{nome: string, links: list<array<string, mixed>>}> o primeiro grupo não tem nome
     */
    public static function grupos(string $tela): array
    {
        $grupos = [
            ['nome' => '', 'links' => [self::link('inicio', t('titulo.inicio'), 'inicio', $tela === 'inicio')]],
            ...self::gruposDoConteudo($tela),
        ];
        if (Sessao::administrador()) {
            $grupos[] = ['nome' => t('menu.site'), 'links' => self::linksDoSite($tela)];
            $grupos[] = ['nome' => t('menu.administracao'), 'links' => self::linksDaAdministracao($tela)];
        }

        return $grupos;
    }

    /**
     * O Conteúdo do menu. Um grupo, como "Páginas", vira um link só, e um módulo que fica dentro de uma
     * página não aparece: a página leva a ele.
     *
     * @return list<array{nome: string, links: list<array<string, mixed>>}>
     */
    private static function gruposDoConteudo(string $tela): array
    {
        $links = [];
        $aberto = self::ehDeModulo($tela) ? Modulos::paraMudar(pedido('m')) : null;
        $grupoAberto = $tela === 'grupo' ? pedido('g') : self::grupoDe($aberto);
        foreach (Modulos::doUsuario() as $slug => $modulo) {
            if ($modulo['dentro'] !== '') {
                continue;
            }
            if ($modulo['grupo'] === '') {
                $atual = $slug === ($aberto['slug'] ?? '');
                $links[$slug] = ['endereco' => Telas::endereco($slug)]
                    + self::link('modulo', $modulo['nome'], $modulo['icone'], $atual);
                continue;
            }
            $grupo = Modulos::enderecoDoGrupo($modulo['grupo']);
            $links["grupo:$grupo"] ??= ['endereco' => '?p=grupo&g=' . rawurlencode($grupo)]
                + self::link('grupo', $modulo['grupo'], 'paginas', $grupo === $grupoAberto);
        }
        $links[] = self::link('imagens', t('titulo.imagens'), 'imagens', $tela === 'imagens');

        return [['nome' => t('menu.conteudo'), 'links' => array_values($links)]];
    }

    /**
     * O grupo do menu de um módulo aberto. Um conteúdo de dentro de uma página conta como da página.
     *
     * @param array<string, mixed>|null $modulo
     */
    private static function grupoDe(?array $modulo): string
    {
        $pagina = $modulo && $modulo['dentro'] !== '' ? Modulos::paraMudar($modulo['dentro']) : $modulo;

        return $pagina && $pagina['grupo'] !== '' ? Modulos::enderecoDoGrupo($pagina['grupo']) : '';
    }

    /** @return list<array<string, mixed>> */
    private static function linksDoSite(string $tela): array
    {
        $links = [
            self::link('email', t('titulo.email'), 'email', $tela === 'email'),
            self::link('integracoes', t('titulo.integracoes'), 'integracoes', $tela === 'integracoes'),
            self::link('modulos', t('titulo.modulos'), 'modulos', $tela === 'modulos'),
        ];
        if (Manutencao::temPagina() || Manutencao::ligada()) {
            array_unshift($links, self::link('no-ar', t('titulo.no_ar'), 'no_ar', $tela === 'no-ar'));
        }

        return $links;
    }

    /** @return list<array<string, mixed>> */
    private static function linksDaAdministracao(string $tela): array
    {
        $emUsuarios = in_array($tela, ['usuarios', 'usuario'], true);

        return [
            self::link('usuarios', t('titulo.usuarios'), 'usuarios', $emUsuarios),
            self::link('copias', t('titulo.copias'), 'copias', $tela === 'copias'),
            self::link('atualizar', t('titulo.atualizar'), 'copias', $tela === 'atualizar'),
            self::link('registro', t('titulo.registro'), 'registro', $tela === 'registro'),
        ];
    }

    /** @return array{endereco: string, rotulo: string, icone: string, atual: bool} */
    private static function link(string $tela, string $rotulo, string $icone, bool $atual): array
    {
        return ['endereco' => "?p=$tela", 'rotulo' => $rotulo, 'icone' => $icone, 'atual' => $atual];
    }

    private static function ehDeModulo(string $tela): bool
    {
        return in_array($tela, ['modulo', 'item'], true);
    }
}
