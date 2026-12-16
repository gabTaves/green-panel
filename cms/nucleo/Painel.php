<?php

declare(strict_types=1);

namespace Cms;

/**
 * Recebe cada pedido do painel: ?p=tela mostra, e um formulário com "acao" executa e redireciona.
 * O HTML fica todo em cms/admin/telas/, para trocar o visual sem mexer aqui.
 */
final class Painel
{
    /** tela => quem pode abrir */
    private const TELAS = [
        'login' => 'publico', 'esqueci' => 'publico', 'redefinir' => 'publico', 'primeiro-acesso' => 'publico',
        'inicio' => 'editor', 'imagens' => 'editor', 'conta' => 'editor',
        'modulo' => 'editor', 'item' => 'editor',
        'usuarios' => 'administrador', 'usuario' => 'administrador', 'registro' => 'administrador',
    ];

    /** ação => [método, quem pode, tela em que o erro aparece] */
    private const ACOES = [
        'entrar' => ['entrar', 'publico', 'login'],
        'esqueci' => ['esqueci', 'publico', 'esqueci'],
        'redefinir' => ['redefinir', 'publico', 'redefinir'],
        'primeiro-acesso' => ['primeiroAcesso', 'publico', 'primeiro-acesso'],
        'sair' => ['sair', 'editor', 'inicio'],
        'trocar-senha' => ['trocarSenha', 'editor', 'conta'],
        'enviar-imagem' => ['enviarImagem', 'editor', 'imagens'],
        'apagar-imagem' => ['apagarImagem', 'editor', 'imagens'],
        'salvar-item' => ['salvarItem', 'editor', 'item'],
        'publicar-item' => ['publicarItem', 'editor', 'item'],
        'descartar-item' => ['descartarItem', 'editor', 'item'],
        'apagar-item' => ['apagarItem', 'editor', 'item'],
        'publicar-tudo' => ['publicarTudo', 'editor', 'modulo'],
        'ordenar' => ['ordenar', 'editor', 'modulo'],
        'salvar-usuario' => ['salvarUsuario', 'administrador', 'usuario'],
        'desfazer' => ['desfazer', 'administrador', 'registro'],
    ];

    public static function atender(string $raiz): void
    {
        self::cabecalhos();
        try {
            Config::iniciar($raiz);
            Pastas::preparar();
            Banco::conectar();
            Migracoes::aplicar();
            Sessao::iniciar();
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
                self::executar();
            } else {
                self::abrir(self::texto($_GET['p'] ?? 'inicio'));
            }
        } catch (\Throwable $erro) {
            error_log('cms: ' . $erro);
            http_response_code(500);
            self::mostrar('erro', ['titulo' => t('titulo.erro')]);
        }
    }

    private static function executar(): void
    {
        // Acima do limite da hospedagem, o PHP descarta o formulário inteiro, inclusive o token
        $limite = bytes((string) ini_get('post_max_size'));
        if ($limite > 0 && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > $limite) {
            Sessao::avisar(t('erro.arquivo_hospedagem', (string) ini_get('post_max_size')), false);
            self::ir(self::texto($_GET['p'] ?? 'inicio'), array_filter(['m' => self::texto($_GET['m'] ?? ''), 'id' => (int) self::texto($_GET['id'] ?? '')]));

            return;
        }
        [$metodo, $papel, $tela] = self::ACOES[post('acao')] ?? [null, 'publico', 'inicio'];
        if (!$metodo || !Sessao::confereToken()) {
            if (post('json') === '1') {
                self::json(403, ['erro' => t('erro.formulario')]);

                return;
            }
            Sessao::avisar(t('erro.formulario'), false);
            self::ir($tela, in_array($tela, ['modulo', 'item'], true) ? self::onde() : []);

            return;
        }
        if (!self::pode($papel)) {
            self::ir('inicio');

            return;
        }
        try {
            self::$metodo();
        } catch (Aviso $aviso) {
            if (post('json') === '1') {
                self::json(422, ['erro' => $aviso->getMessage()]);

                return;
            }
            http_response_code(422);
            self::abrir($tela, $aviso->getMessage(), $aviso instanceof Conflito);
        }
    }

    private static function abrir(string $tela, string $erro = '', bool $conflito = false): void
    {
        if (!Banco::contar('cms_usuarios')) {
            $tela = 'primeiro-acesso';
        } elseif ($tela === 'primeiro-acesso') {
            $tela = 'inicio';
        }
        $modulo = Modulos::um(self::texto($_POST['m'] ?? $_GET['m'] ?? ''));
        if (!$modulo && in_array($tela, ['modulo', 'item'], true) && Sessao::usuario()) {
            $tela = 'nada';
        }
        $papel = self::TELAS[$tela] ?? null;
        if ($papel !== null && !self::pode($papel)) {
            self::ir(Sessao::usuario() ? 'inicio' : 'login');

            return;
        }
        if ($papel === 'publico' && Sessao::usuario()) {
            self::ir('inicio');

            return;
        }
        if ($papel === null) {
            http_response_code(404);
        }
        $id = (int) self::texto($_POST['id'] ?? $_GET['id'] ?? '0');
        if ($modulo && $modulo['unico'] && $erro === '') { // sem lista: vai direto ao único item
            $unico = (int) (Itens::noPainel($modulo['tabela'])[0]['id'] ?? 0);
            if ($tela === 'modulo' || ($tela === 'item' && $id !== $unico)) {
                self::ir('item', array_filter(['m' => $modulo['slug'], 'id' => $unico]));

                return;
            }
        }
        $aviso = $erro !== '' ? [$erro, false] : Sessao::pegarAviso();
        if ($tela === 'item' && $id && !Itens::um($modulo['tabela'], $id)) {
            Sessao::avisar(t('erro.item_sumiu'), false);
            self::ir('modulo', ['m' => $modulo['slug']]);

            return;
        }
        $dados = match ($tela) {
            'primeiro-acesso' => ['titulo' => t('titulo.primeiro_acesso'), 'arquivoCodigo' => basename(self::codigoInicial())],
            'login' => ['titulo' => t('titulo.login')],
            'esqueci' => ['titulo' => t('titulo.esqueci')],
            'redefinir' => ['titulo' => t('titulo.redefinir'), 'codigo' => $codigo = self::texto($_POST['codigo'] ?? $_GET['codigo'] ?? ''), 'valido' => Recuperacao::valida($codigo)],
            'inicio' => ['titulo' => t('titulo.ola', Sessao::usuario()['nome']), 'modulos' => Modulos::lista()],
            'modulo' => ['titulo' => $modulo['nome'], 'modulo' => $modulo, 'itens' => Itens::noPainel($modulo['tabela'], 'ordem')],
            'item' => self::dadosDoItem($modulo, $id) + ['conflito' => $conflito],
            'imagens' => ['titulo' => t('titulo.imagens'), 'imagens' => Banco::buscar('cms_imagens', [], 'id desc', 60)],
            'conta' => ['titulo' => t('titulo.conta')],
            'usuarios' => ['titulo' => t('titulo.usuarios'), 'usuarios' => Banco::buscar('cms_usuarios', [], 'nome')],
            'usuario' => ['titulo' => $id ? t('titulo.usuario_editar') : t('titulo.usuario_novo'), 'item' => $id ? Banco::um('cms_usuarios', ['id' => $id]) : null],
            'registro' => ['titulo' => t('titulo.registro'), 'registros' => Registro::listar(100)],
            default => ['titulo' => t('titulo.nao_encontrada')],
        };
        self::mostrar($papel === null ? 'nao-encontrada' : $tela, $dados + ['aviso' => $aviso, 'tela' => $tela]);
    }

    /**
     * @param array<string, mixed> $modulo
     * @return array<string, mixed>
     */
    private static function dadosDoItem(array $modulo, int $id): array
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
            'previa' => "../../$pagina?previa=" . Previa::codigo(),
        ];
    }

    private static function salvarItem(): void
    {
        [$modulo, $id] = self::gravarItem();
        Sessao::avisar(t('aviso.rascunho'));
        self::ir('item', ['m' => $modulo['slug'], 'id' => $id]);
    }

    private static function publicarItem(): void
    {
        $modulo = Banco::transacao(static function (): array {
            [$modulo, $id, $versao] = self::gravarItem();
            Itens::publicar($modulo['tabela'], $id, $versao);

            return $modulo;
        });
        Sessao::avisar(t('aviso.publicado'));
        self::ir('modulo', ['m' => $modulo['slug']]);
    }

    /**
     * Grava o formulário no rascunho. Se nada mudou, não mexe.
     *
     * @return array{array<string, mixed>, int, int} módulo, id e versão
     */
    private static function gravarItem(): array
    {
        $modulo = self::modulo();
        $tabela = $modulo['tabela'];
        $id = (int) post('id');
        $atual = $id ? (Itens::um($tabela, $id) ?? throw new Aviso(t('erro.item_sumiu'))) : Campos::vazio($modulo);
        $dados = Campos::receber($modulo, $atual);
        if (!$id) {
            $ordens = array_column(Itens::noPainel($tabela), 'ordem');
            if ($modulo['unico'] && $ordens) { // outra pessoa salvou primeiro
                throw new Conflito(t('erro.conflito'));
            }
            $id = Itens::criar($tabela, $dados + ['ordem' => $ordens ? (int) max($ordens) + 1 : 1]);
        } elseif ($atual['remover'] || (int) post('versao') !== (int) $atual['versao'] || array_map('strval', $dados) !== array_map('strval', array_replace($dados, array_intersect_key($atual, $dados)))) {
            Itens::salvar($tabela, $id, (int) post('versao'), $dados);
        }

        return [$modulo, $id, (int) Itens::um($tabela, $id)['versao']];
    }

    private static function descartarItem(): void
    {
        $modulo = self::modulo();
        Itens::descartar($modulo['tabela'], (int) post('id'), (int) post('versao'));
        Sessao::avisar(t('aviso.descartado'));
        self::ir('item', self::onde());
    }

    private static function apagarItem(): void
    {
        $modulo = self::modulo();
        Itens::apagar($modulo['tabela'], (int) post('id'), (int) post('versao'));
        Sessao::avisar(t(Itens::um($modulo['tabela'], (int) post('id')) ? 'aviso.marcado_apagar' : 'aviso.apagado'));
        self::ir('modulo', ['m' => $modulo['slug']]);
    }

    private static function publicarTudo(): void
    {
        $modulo = self::modulo();
        Sessao::avisar(t('aviso.publicados', Itens::publicarTudo($modulo['tabela'])));
        self::ir('modulo', ['m' => $modulo['slug']]);
    }

    /** Ordem nova vinda de arrastar (ids) ou dos botões de subir e descer. Fica no rascunho, como o resto. */
    private static function ordenar(): void
    {
        $modulo = self::modulo();
        Banco::transacao(static function () use ($modulo): void {
            $itens = array_column(Itens::noPainel($modulo['tabela'], 'ordem'), null, 'id');
            $ids = array_keys($itens);
            $posicao = array_search((int) (post('subir') ?: post('descer')), $ids, true);
            $vizinho = $posicao === false ? -1 : $posicao + (post('subir') !== '' ? -1 : 1);
            if (isset($ids[$vizinho])) {
                [$ids[$posicao], $ids[$vizinho]] = [$ids[$vizinho], $ids[$posicao]];
            } elseif ($posicao === false) {
                $enviados = array_map('intval', explode(',', post('ids', 5000)));
                $ids = array_unique([...array_intersect($enviados, $ids), ...$ids]); // quem não veio fica no fim
            }
            foreach (array_values($ids) as $i => $id) {
                if ((int) $itens[$id]['ordem'] !== $i + 1) {
                    Itens::mover($modulo['tabela'], $id, (int) $itens[$id]['versao'], $i + 1);
                }
            }
        });
        Sessao::avisar(t('aviso.ordem'));
        self::ir('modulo', ['m' => $modulo['slug']]);
    }

    /** @return array<string, mixed> */
    private static function modulo(): array
    {
        return Modulos::um(post('m')) ?? throw new \RuntimeException('Módulo desconhecido');
    }

    /** @return array<string, string|int> módulo e item do pedido, para voltar à mesma tela */
    private static function onde(): array
    {
        return array_filter(['m' => post('m') ?: self::texto($_GET['m'] ?? ''), 'id' => (int) post('id')]);
    }

    private static function entrar(): void
    {
        Sessao::entrar(Usuarios::entrar(post('email'), postSenha('senha')));
        self::ir('inicio');
    }

    private static function sair(): void
    {
        Sessao::sair();
        Sessao::avisar(t('aviso.saiu'));
        self::ir('login');
    }

    /** Cria o primeiro administrador. O código prova que a pessoa tem acesso aos arquivos do site. */
    private static function primeiroAcesso(): void
    {
        if (!Tentativas::permitir(['primeiro-acesso:' . Tentativas::ip()])) {
            throw new Aviso(t('erro.tentativas'));
        }
        $arquivo = self::codigoInicial();
        if (!hash_equals(trim((string) file_get_contents($arquivo)), post('codigo'))) {
            throw new Aviso(t('erro.codigo'));
        }
        self::conferirRepeticao();
        Banco::transacao(static function (): void {
            if (Banco::contar('cms_usuarios')) {
                throw new Aviso(t('erro.primeiro_feito'));
            }
            Usuarios::criar(post('nome'), post('email'), postSenha('senha'), 'administrador');
        });
        unlink($arquivo);
        Sessao::entrar(Banco::um('cms_usuarios', []));
        self::ir('inicio');
    }

    private static function esqueci(): void
    {
        $endereco = self::endereco();
        $email = post('email');
        Sessao::avisar(t('aviso.link_enviado'));
        self::ir('login');
        // Responde antes de enviar, quando a hospedagem permite: a demora não revela quem tem cadastro
        session_write_close();
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }
        Recuperacao::pedir($email, $endereco);
    }

    private static function redefinir(): void
    {
        self::conferirRepeticao();
        Recuperacao::redefinir(post('codigo'), postSenha('senha'));
        Sessao::avisar(t('aviso.senha_nova'));
        self::ir('login');
    }

    private static function trocarSenha(): void
    {
        $id = (int) Sessao::usuario()['id'];
        self::conferirRepeticao();
        if (!Usuarios::confereSenha($id, postSenha('atual'))) {
            throw new Aviso(t('erro.senha_atual'));
        }
        Usuarios::trocarSenha($id, postSenha('senha'));
        Sessao::entrar(Banco::um('cms_usuarios', ['id' => $id])); // os outros acessos caem, este continua
        Sessao::avisar(t('aviso.senha_trocada'));
        self::ir('conta');
    }

    private static function enviarImagem(): void
    {
        $id = Imagens::receber($_FILES['imagem'] ?? []);
        if (post('json') === '1') {
            self::json(200, ['id' => $id] + Site::imagem($id));

            return;
        }
        Sessao::avisar(t('aviso.imagem_enviada'));
        self::ir('imagens');
    }

    private static function apagarImagem(): void
    {
        if (Modulos::usaImagem((int) post('id'))) {
            throw new Aviso(t('erro.imagem_em_uso'));
        }
        Imagens::apagar((int) post('id'));
        Sessao::avisar(t('aviso.imagem_apagada'));
        self::ir('imagens');
    }

    private static function salvarUsuario(): void
    {
        $id = (int) post('id');
        if ($id) {
            Usuarios::alterar($id, post('nome'), post('papel'), post('ativo') === '1');
        } else {
            self::conferirRepeticao();
            Usuarios::criar(post('nome'), post('email'), postSenha('senha'), post('papel'));
        }
        Sessao::avisar(t('aviso.usuario_salvo'));
        self::ir('usuarios');
    }

    private static function desfazer(): void
    {
        Itens::desfazer((int) post('id'));
        Sessao::avisar(t('aviso.restaurado'));
        self::ir('registro');
    }

    private static function conferirRepeticao(): void
    {
        if (postSenha('senha') !== postSenha('repetir')) {
            throw new Aviso(t('erro.senhas_diferentes'));
        }
    }

    private static function pode(string $papel): bool
    {
        return $papel === 'publico' || ($papel === 'editor' ? Sessao::usuario() !== null : Sessao::administrador());
    }

    /** Arquivo com o código do primeiro acesso, criado quando ainda não há usuários. */
    private static function codigoInicial(): string
    {
        $arquivo = Config::raiz('dados/primeiro-acesso.txt');
        if (!is_file($arquivo)) {
            file_put_contents($arquivo, bin2hex(random_bytes(8)), LOCK_EX);
        }

        return $arquivo;
    }

    /**
     * URL do painel para o link do e-mail. Vem do CMS_URL, porque o endereço do pedido pode ser forjado
     * e levaria a pessoa a um site falso. Só no próprio computador ele é aceito.
     */
    private static function endereco(): string
    {
        $caminho = strtok((string) $_SERVER['REQUEST_URI'], '?');
        $site = rtrim(Config::ler('CMS_URL'), '/');
        if ($site !== '') {
            return $site . '/cms/admin/';
        }
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
        if (preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/D', $host)) {
            return (Sessao::https() ? 'https' : 'http') . "://$host$caminho";
        }
        error_log('cms: preencha CMS_URL no mail/.env para a recuperação de senha funcionar.');
        throw new Aviso(t('erro.sem_cms_url'));
    }

    private static function texto(mixed $valor): string
    {
        return is_string($valor) ? $valor : '';
    }

    /** @param array<string, string|int> $extra */
    private static function ir(string $tela, array $extra = []): void
    {
        header('Location: ?' . http_build_query(['p' => $tela] + $extra), true, 303);
    }

    /** @param array<string, mixed> $dados */
    private static function json(int $codigo, array $dados): void
    {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($dados, JSON_THROW_ON_ERROR);
    }

    /** @param array<string, mixed> $dados */
    private static function mostrar(string $tela, array $dados): void
    {
        $dados += ['aviso' => null, 'tela' => $tela, 'usuario' => Sessao::usuario()];
        // Cada arquivo com as suas próprias variáveis: o que a tela cria não chega à base
        $incluir = static function (string $arquivo, array $dados): void {
            extract($dados, EXTR_SKIP);
            require Config::raiz('cms/admin/telas/' . func_get_arg(0) . '.php');
        };
        ob_start();
        $incluir($tela, $dados);
        $incluir('_base', $dados + ['conteudo' => ob_get_clean()]);
    }

    private static function cabecalhos(): void
    {
        header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; frame-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
        header('X-Content-Type-Options: nosniff');
        header('X-Robots-Tag: noindex, nofollow');
        header('Referrer-Policy: no-referrer');
        header('Cache-Control: no-store');
    }
}
