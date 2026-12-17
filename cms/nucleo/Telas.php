<?php

declare(strict_types=1);

namespace Cms;

/** Busca o que cada tela mostra. As chaves viram variáveis no arquivo da tela, em cms/admin/telas/. */
final class Telas
{
    private const IMAGENS_NA_TELA = 60;
    private const REGISTROS_NA_TELA = 100;
    private const PENDENCIAS_POR_MODULO = 3;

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
                'pendencias' => self::pendencias(),
                'cartoes' => array_map([self::class, 'cartao'], self::semGrupo(Modulos::lista())),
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
            'integracoes' => self::integracoes(),
            'no-ar' => [
                'titulo' => t('titulo.no_ar'),
                'temPagina' => Manutencao::temPagina(),
                'emManutencao' => Manutencao::ligada(),
            ],
            'registro' => self::registro(pedido('quem')),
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
            ...self::gruposDoConteudo($tela),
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
     * @param array<string, mixed> $onde
     * @return array{linhas: list<array<string, mixed>>, pagina: int, paginas: int}
     */
    private static function pagina(string $tabela, int $porPagina, array $onde = []): array
    {
        $paginas = max(1, (int) ceil(Banco::contar($tabela, $onde) / $porPagina));
        $pagina = min(max(1, (int) pedido('pagina')), $paginas);

        return [
            'linhas' => Banco::buscar($tabela, $onde, 'id desc', $porPagina, ($pagina - 1) * $porPagina),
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
     * O registro de todos ou de uma pessoa. "sistema" mostra o que ninguém fez pelo painel, como senhas erradas.
     *
     * @return array<string, mixed>
     */
    private static function registro(string $quem): array
    {
        $onde = match (true) {
            $quem === 'sistema' => ['usuario_id' => null],
            (int) $quem > 0 => ['usuario_id' => (int) $quem],
            default => [],
        };
        $pessoas = array_column(Banco::buscar('cms_usuarios', [], 'nome'), 'nome', 'id');

        return [
            'titulo' => t('titulo.registro'),
            'quem' => $onde ? $quem : '',
            'pessoas' => ['' => t('texto.todos')] + $pessoas + ['sistema' => t('texto.sem_pessoa')],
        ] + self::pagina('cms_registro', self::REGISTROS_NA_TELA, $onde);
    }

    /**
     * O que falta fazer no site: preencher, publicar ou, para o administrador, configurar.
     *
     * @return list<array{endereco: string, nome: string, onde: string, falta: string}>
     */
    private static function pendencias(): array
    {
        $lista = [];
        foreach (Modulos::lista() as $modulo) {
            array_push($lista, ...self::pendenciasDoModulo($modulo));
        }
        if (Sessao::administrador() && Config::ler('SMTP_HOST') === '') {
            $lista[] = self::pendencia('?p=email', t('titulo.email'), '', t('texto.falta_email'));
        }

        return $lista;
    }

    /**
     * @param array<string, mixed> $modulo
     * @return list<array{endereco: string, nome: string, onde: string, falta: string}>
     */
    private static function pendenciasDoModulo(array $modulo): array
    {
        $slug = $modulo['slug'];
        $itens = Modulos::itens($modulo);
        if ($modulo['unico']) {
            $nuncaPublicado = !($itens[0]['publicado'] ?? false);
            $falta = $nuncaPublicado ? t('texto.falta_preencher') : Modulos::situacao($itens[0], $modulo)[1];
            $pendente = $nuncaPublicado || $itens[0]['pendente'];

            return $pendente ? [self::pendencia(self::endereco($slug), $modulo['nome'], '', $falta)] : [];
        }
        $pendentes = array_filter($itens, static fn (array $item): bool => $item['pendente']);
        $lista = [];
        foreach (array_slice($pendentes, 0, self::PENDENCIAS_POR_MODULO) as $item) {
            $endereco = self::endereco($slug, (int) $item['id']);
            $nome = Modulos::nomeDoItem($modulo, $item);
            $lista[] = self::pendencia($endereco, $nome, $modulo['nome'], Modulos::situacao($item, $modulo)[1]);
        }
        $outros = count($pendentes) - count($lista);
        if ($outros > 0) {
            $lista[] = self::pendencia(self::endereco($slug), $modulo['nome'], '', t('texto.mais_pendentes', $outros));
        }

        return $lista;
    }

    /** @return array{endereco: string, nome: string, onde: string, falta: string} */
    private static function pendencia(string $endereco, string $nome, string $onde, string $falta): array
    {
        return ['endereco' => $endereco, 'nome' => $nome, 'onde' => $onde, 'falta' => $falta];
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
            'fotoInteira' => $modulo['foto_inteira'],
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
        $paginaDoModulo = Config::painel('paginas', [])[$modulo['slug']] ?? '';
        $enderecoDaPrevia = self::enderecoDaPrevia($modulo, $id);

        return [
            'titulo' => match (true) {
                $modulo['unico'] => $modulo['nome'],
                $id > 0 => Modulos::nomeDoItem($modulo, $item),
                default => $modulo['novo'] ?: t('titulo.novo', $modulo['singular']),
            },
            'modulo' => $modulo,
            'item' => $item,
            'situacao' => Modulos::situacao($item, $modulo),
            'previa' => $enderecoDaPrevia($paginaDoModulo),
            'partes' => self::partesDoFormulario($modulo, $enderecoDaPrevia),
        ];
    }

    /**
     * Monta o endereço de uma página na prévia. Em "portfolio/{id}", entra o número do item.
     *
     * @param array<string, mixed> $modulo
     * @return callable(string): string
     */
    private static function enderecoDaPrevia(array $modulo, int $id): callable
    {
        $itemNovo = $id === 0 ? ['novo' => $modulo['slug']] : [];
        $parametros = http_build_query(['previa' => Previa::codigo()] + $itemNovo);

        return static fn (string $pagina): string => '../../' . str_replace('{id}', "$id", $pagina) . "?$parametros";
    }

    /**
     * Os campos do formulário, separados pelas seções do módulo. A parte sem nome é a dos campos soltos.
     *
     * @param array<string, mixed> $modulo
     * @param callable(string): string $enderecoDaPrevia
     * @return array<string, array<string, array<string, mixed>>> nome da parte => campos, com o endereço em "previa"
     */
    private static function partesDoFormulario(array $modulo, callable $enderecoDaPrevia): array
    {
        $partes = ['' => []];
        $parteDoCampo = [];
        foreach ($modulo['secoes'] as $nome => $secao) {
            $partes[$nome] = [];
            $parteDoCampo += array_fill_keys($secao['campos'], $nome);
        }
        foreach ($modulo['campos'] as $nome => $campo) {
            $parte = $parteDoCampo[$nome] ?? '';
            $pagina = $campo['pagina'] ?? $modulo['secoes'][$parte]['pagina'] ?? null;
            $partes[$parte][$nome] = $campo + ['previa' => $pagina === null ? '' : $enderecoDaPrevia($pagina)];
        }

        return array_filter($partes);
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

    /**
     * Os módulos no menu: primeiro os que têm categoria própria, como "Páginas", e depois o Conteúdo.
     *
     * @return list<array{nome: string, links: list<array<string, mixed>>}>
     */
    private static function gruposDoConteudo(string $tela): array
    {
        $links = [];
        $moduloAberto = self::ehDeModulo($tela) ? pedido('m') : '';
        foreach (Modulos::lista() as $slug => $modulo) {
            $atual = $slug === $moduloAberto;
            $links[$modulo['grupo']][] = ['endereco' => self::endereco($slug)]
                + self::link('modulo', $modulo['nome'], $modulo['icone'], $atual);
        }
        $conteudo = $links[''] ?? [];
        $conteudo[] = self::link('imagens', t('titulo.imagens'), 'imagens', $tela === 'imagens');
        unset($links['']);

        $grupos = [];
        foreach ($links as $nome => $doGrupo) {
            $grupos[] = ['nome' => (string) $nome, 'links' => $doGrupo];
        }
        $grupos[] = ['nome' => t('menu.conteudo'), 'links' => $conteudo];

        return $grupos;
    }

    /**
     * @param array<string, array<string, mixed>> $modulos
     * @return array<string, array<string, mixed>>
     */
    private static function semGrupo(array $modulos): array
    {
        return array_filter($modulos, static fn (array $modulo): bool => $modulo['grupo'] === '');
    }

    /** @return array<string, mixed> */
    private static function integracoes(): array
    {
        $valores = [];
        foreach (Integracoes::CAMPOS as $nome) {
            $valores[$nome] = isset($_POST[$nome]) ? post($nome) : Config::ler($nome);
        }

        return ['titulo' => t('titulo.integracoes'), 'valores' => $valores];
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
