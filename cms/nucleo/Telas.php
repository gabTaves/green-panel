<?php

declare(strict_types=1);

namespace Cms;

/** Busca o que cada tela mostra. As chaves viram variáveis no arquivo da tela, em cms/admin/telas/. */
final class Telas
{
    private const IMAGENS_NA_TELA = 60;
    private const REGISTROS_NA_TELA = 100;

    /**
     * @param Aviso|null $erro o que impediu a ação, quando a tela volta com erro
     * @return array<string, mixed>
     */
    public static function dados(string $tela, ?Aviso $erro = null): array
    {
        return match ($tela) {
            'primeiro-acesso' => [
                'titulo' => t('titulo.primeiro_acesso'),
                'arquivoCodigo' => 'dados/' . basename(Acoes\Acesso::arquivoDoCodigo()),
            ],
            'login' => ['titulo' => t('titulo.login')],
            'esqueci' => ['titulo' => t('titulo.esqueci')],
            'redefinir' => self::redefinir(),
            'inicio' => [
                'titulo' => t('titulo.ola', Sessao::usuario()['nome']),
                'cartoes' => array_map([self::class, 'cartao'], Modulos::lista()),
            ],
            'modulo' => self::modulo(Modulos::um(pedido('m'))),
            'item' => self::item(Modulos::um(pedido('m')), (int) pedido('id')) + [
                'conflito' => $erro instanceof Conflito,
            ],
            'imagens' => ['titulo' => t('titulo.imagens')] + self::pagina('cms_imagens', self::IMAGENS_NA_TELA),
            'conta' => ['titulo' => t('titulo.conta')],
            'usuarios' => [
                'titulo' => t('titulo.usuarios'),
                'usuarios' => Banco::buscar('cms_usuarios', [], 'nome'),
            ],
            'usuario' => self::usuario((int) pedido('id')),
            'modulos' => [
                'titulo' => t('titulo.modulos'),
                'modulos' => Modulos::doSite(),
                'ligados' => array_keys(Modulos::lista()),
            ],
            'copias' => ['titulo' => t('titulo.copias'), 'copias' => Copias::lista()],
            'email' => self::email(),
            'no-ar' => [
                'titulo' => t('titulo.no_ar'),
                'temPagina' => Manutencao::temPagina(),
                'emManutencao' => Manutencao::ligada(),
            ],
            'registro' => ['titulo' => t('titulo.registro')] + self::pagina('cms_registro', self::REGISTROS_NA_TELA),
        };
    }

    /**
     * Os links da lateral, separados por assunto. O editor só tem o início e o conteúdo.
     *
     * @return list<array{nome: string, links: list<array<string, mixed>>}> o primeiro grupo não tem nome
     */
    public static function menu(string $tela): array
    {
        $grupos = [
            ['nome' => '', 'links' => [self::link('inicio', t('titulo.inicio'), 'inicio', $tela === 'inicio')]],
            ['nome' => t('menu.conteudo'), 'links' => self::linksDoConteudo($tela)],
        ];
        if (Sessao::administrador()) {
            $grupos[] = ['nome' => t('menu.site'), 'links' => self::linksDoSite($tela)];
            $grupos[] = ['nome' => t('menu.administracao'), 'links' => self::linksDaAdministracao($tela)];
        }

        return $grupos;
    }

    /** Endereço da lista de um módulo ou, com o número, de um item. Com 0, do formulário de um item novo. */
    public static function endereco(string $slug, ?int $item = null): string
    {
        $parametros = ['p' => $item === null ? 'modulo' : 'item', 'm' => $slug];

        return '?' . http_build_query($parametros + array_filter(['id' => $item]));
    }

    /** @return array<string, string|int> módulo e item do pedido, para voltar à mesma tela */
    public static function moduloEItem(): array
    {
        return array_filter(['m' => pedido('m'), 'id' => (int) pedido('id')]);
    }

    /**
     * Uma página de uma lista longa, do mais novo para o mais antigo.
     *
     * @return array{linhas: list<array<string, mixed>>, pagina: int, paginas: int}
     */
    private static function pagina(string $tabela, int $porPagina): array
    {
        $paginas = max(1, (int) ceil(Banco::contar($tabela) / $porPagina));
        $pagina = min(max(1, (int) pedido('pagina')), $paginas);

        return [
            'linhas' => Banco::buscar($tabela, [], 'id desc', $porPagina, ($pagina - 1) * $porPagina),
            'pagina' => $pagina,
            'paginas' => $paginas,
        ];
    }

    /** @return array<string, mixed> */
    private static function redefinir(): array
    {
        $codigo = pedido('codigo');

        return [
            'titulo' => t('titulo.redefinir'),
            'codigo' => $codigo,
            'valido' => Recuperacao::valida($codigo),
        ];
    }

    /**
     * Um módulo na tela inicial.
     *
     * @param array<string, mixed> $modulo
     * @return array<string, mixed>
     */
    private static function cartao(array $modulo): array
    {
        $itens = Modulos::itens($modulo);
        $noAr = count(array_filter($itens, static fn (array $item): bool => (bool) $item['publicado']));

        return [
            'endereco' => self::endereco($modulo['slug']),
            'nome' => $modulo['nome'],
            'icone' => $modulo['icone'],
            'foto' => $itens ? Modulos::fotoDoItem($modulo, $itens[0]) : null,
            'resumo' => match (true) {
                !$modulo['unico'] => t('texto.publicados', $noAr),
                $noAr > 0 => t('situacao.no_ar'),
                default => t('texto.falta_preencher'),
            },
            'pendentes' => self::pendentes($itens),
        ];
    }

    /**
     * @param array<string, mixed> $modulo
     * @return array<string, mixed>
     */
    private static function modulo(array $modulo): array
    {
        $itens = Modulos::itens($modulo);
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
            'endereco' => self::endereco($modulo['slug'], $id),
            'nome' => Modulos::nomeDoItem($modulo, $item),
            'periodo' => $datas ? Datas::periodo($datas[0], $datas[1], Idiomas::padrao()) : '',
            'foto' => Modulos::fotoDoItem($modulo, $item),
            'situacao' => Modulos::situacao($item, $modulo),
        ];
    }

    /**
     * @param array<string, mixed> $modulo
     * @return array<string, mixed>
     */
    private static function item(array $modulo, int $id): array
    {
        $item = $id ? Itens::um($modulo['tabela'], $id) : Campos::vazio($modulo);
        if (isset($_POST['f'])) { // voltou com erro: mantém o que a pessoa digitou e a versão que ela abriu
            $item = ['versao' => (int) post('versao')] + Campos::enviados($modulo, $item) + $item;
        }
        $pagina = Config::painel('paginas', [])[$modulo['slug']] ?? '';

        return [
            'titulo' => match (true) {
                $modulo['unico'] => $modulo['nome'],
                $id > 0 => Modulos::nomeDoItem($modulo, $item),
                default => t('titulo.novo', $modulo['singular']),
            },
            'modulo' => $modulo,
            'item' => $item,
            'situacao' => Modulos::situacao($item, $modulo),
            'previa' => "../../$pagina?previa=" . Previa::codigo(),
        ];
    }

    /** @return array<string, mixed> o usuário como está no banco ou, depois de um erro, como foi digitado */
    private static function usuario(int $id): array
    {
        $salvo = $id ? Banco::um('cms_usuarios', ['id' => $id]) : null;
        $valores = isset($_POST['nome'])
            ? ['nome' => post('nome'), 'papel' => post('papel'), 'ativo' => post('ativo') === '1']
            : $salvo ?? ['nome' => '', 'papel' => 'editor', 'ativo' => true];

        return [
            'titulo' => t($id ? 'titulo.usuario_editar' : 'titulo.usuario_novo'),
            'salvo' => $salvo,
            'valores' => $valores,
        ];
    }

    /** @return array<string, mixed> */
    private static function email(): array
    {
        $padroes = [
            'SMTP_HOST' => '',
            'SMTP_SECURE' => 'tls',
            'SMTP_PORT' => '587',
            'SMTP_USER' => '',
            'MAIL_FROM' => '',
            'MAIL_FROM_NAME' => '',
            'MAIL_TO' => '',
            'CMS_URL' => '',
        ];
        $valores = [];
        foreach ($padroes as $nome => $padrao) {
            $valores[$nome] = isset($_POST[$nome]) ? post($nome, 500) : Config::ler($nome, $padrao);
        }

        return [
            'titulo' => t('titulo.email'),
            'valores' => $valores,
            'temSenha' => Config::ler('SMTP_PASS') !== '',
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function linksDoConteudo(string $tela): array
    {
        $links = [];
        $moduloAberto = self::ehDeModulo($tela) ? pedido('m') : '';
        foreach (Modulos::lista() as $slug => $modulo) {
            $atual = $slug === $moduloAberto;
            $links[] = ['endereco' => self::endereco($slug)]
                + self::link('modulo', $modulo['nome'], $modulo['icone'], $atual);
        }
        $links[] = self::link('imagens', t('titulo.imagens'), 'imagens', $tela === 'imagens');

        return $links;
    }

    /** @return list<array<string, mixed>> */
    private static function linksDoSite(string $tela): array
    {
        $links = [
            self::link('email', t('titulo.email'), 'email', $tela === 'email'),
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

    /** @param list<array<string, mixed>> $itens */
    private static function pendentes(array $itens): int
    {
        return count(array_filter($itens, static fn (array $item): bool => $item['pendente']));
    }
}
