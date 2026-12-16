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
        'salvar-usuario' => ['salvarUsuario', 'administrador', 'usuario'],
        'desfazer' => ['desfazer', 'administrador', 'registro'],
    ];

    public static function atender(string $raiz): void
    {
        self::cabecalhos();
        try {
            Config::iniciar($raiz);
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
            self::mostrar('erro', ['titulo' => 'O painel está com um problema']);
        }
    }

    private static function executar(): void
    {
        // Acima do limite da hospedagem, o PHP descarta o formulário inteiro, inclusive o token
        $limite = bytes((string) ini_get('post_max_size'));
        if ($limite > 0 && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > $limite) {
            Sessao::avisar('O arquivo é maior do que a hospedagem aceita (' . ini_get('post_max_size') . ').', false);
            self::ir(self::texto($_GET['p'] ?? 'inicio'));

            return;
        }
        [$metodo, $papel, $tela] = self::ACOES[post('acao')] ?? [null, 'publico', 'inicio'];
        if (!$metodo || !Sessao::confereToken()) {
            Sessao::avisar('O formulário expirou. Tente de novo.', false);
            self::ir($tela);

            return;
        }
        if (!self::pode($papel)) {
            self::ir('inicio');

            return;
        }
        try {
            self::$metodo();
        } catch (Aviso $aviso) {
            http_response_code(422);
            self::abrir($tela, $aviso->getMessage());
        }
    }

    private static function abrir(string $tela, string $erro = ''): void
    {
        if (!Banco::contar('cms_usuarios')) {
            $tela = 'primeiro-acesso';
        } elseif ($tela === 'primeiro-acesso') {
            $tela = 'inicio';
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
        $aviso = $erro !== '' ? [$erro, false] : Sessao::pegarAviso();
        $id = (int) self::texto($_POST['id'] ?? $_GET['id'] ?? '0');
        $dados = match ($tela) {
            'primeiro-acesso' => ['titulo' => 'Primeiro acesso', 'arquivo' => basename(self::codigoInicial())],
            'login' => ['titulo' => 'Entrar'],
            'esqueci' => ['titulo' => 'Recuperar a senha'],
            'redefinir' => ['titulo' => 'Nova senha', 'codigo' => $codigo = self::texto($_POST['codigo'] ?? $_GET['codigo'] ?? ''), 'valido' => Recuperacao::valida($codigo)],
            'inicio' => ['titulo' => 'Início'],
            'imagens' => ['titulo' => 'Imagens', 'imagens' => Banco::buscar('cms_imagens', [], 'id desc', 60)],
            'conta' => ['titulo' => 'Minha conta'],
            'usuarios' => ['titulo' => 'Usuários', 'usuarios' => Banco::buscar('cms_usuarios', [], 'nome')],
            'usuario' => ['titulo' => $id ? 'Editar usuário' : 'Novo usuário', 'item' => $id ? Banco::um('cms_usuarios', ['id' => $id]) : null],
            'registro' => ['titulo' => 'Registro', 'registros' => Registro::listar(100)],
            default => ['titulo' => 'Página não encontrada'],
        };
        self::mostrar($papel === null ? 'nao-encontrada' : $tela, $dados + ['aviso' => $aviso, 'tela' => $tela]);
    }

    private static function entrar(): void
    {
        Sessao::entrar(Usuarios::entrar(post('email'), postSenha('senha')));
        self::ir('inicio');
    }

    private static function sair(): void
    {
        Sessao::sair();
        Sessao::avisar('Você saiu do painel.');
        self::ir('login');
    }

    /** Cria o primeiro administrador. O código prova que a pessoa tem acesso aos arquivos do site. */
    private static function primeiroAcesso(): void
    {
        if (!Tentativas::permitir(['primeiro-acesso:' . Tentativas::ip()])) {
            throw new Aviso('Muitas tentativas. Espere 15 minutos e tente de novo.');
        }
        $arquivo = self::codigoInicial();
        if (!hash_equals(trim((string) file_get_contents($arquivo)), post('codigo'))) {
            throw new Aviso('O código não confere.');
        }
        self::conferirRepeticao();
        Banco::transacao(static function (): void {
            if (Banco::contar('cms_usuarios')) {
                throw new Aviso('O primeiro acesso já foi feito.');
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
        Sessao::avisar('Se o e-mail estiver cadastrado, você vai receber um link em alguns minutos.');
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
        Sessao::avisar('Senha trocada. Entre com a nova.');
        self::ir('login');
    }

    private static function trocarSenha(): void
    {
        $id = (int) Sessao::usuario()['id'];
        self::conferirRepeticao();
        if (!Usuarios::confereSenha($id, postSenha('atual'))) {
            throw new Aviso('A senha atual não confere.');
        }
        Usuarios::trocarSenha($id, postSenha('senha'));
        Sessao::entrar(Banco::um('cms_usuarios', ['id' => $id])); // os outros acessos caem, este continua
        Sessao::avisar('Senha trocada.');
        self::ir('conta');
    }

    private static function enviarImagem(): void
    {
        Imagens::receber($_FILES['imagem'] ?? []);
        Sessao::avisar('Imagem enviada.');
        self::ir('imagens');
    }

    private static function apagarImagem(): void
    {
        Imagens::apagar((int) post('id'));
        Sessao::avisar('Imagem apagada.');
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
        Sessao::avisar('Usuário salvo.');
        self::ir('usuarios');
    }

    private static function desfazer(): void
    {
        Itens::desfazer((int) post('id'));
        Sessao::avisar('Versão anterior restaurada.');
        self::ir('registro');
    }

    private static function conferirRepeticao(): void
    {
        if (postSenha('senha') !== postSenha('repetir')) {
            throw new Aviso('As duas senhas estão diferentes.');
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
        throw new Aviso('A recuperação por e-mail ainda não está configurada. Fale com quem cuida do site.');
    }

    private static function texto(mixed $valor): string
    {
        return is_string($valor) ? $valor : '';
    }

    private static function ir(string $tela): void
    {
        header('Location: ?p=' . rawurlencode($tela), true, 303);
    }

    /** @param array<string, mixed> $dados */
    private static function mostrar(string $tela, array $dados): void
    {
        $dados += ['aviso' => null, 'tela' => $tela, 'usuario' => Sessao::usuario()];
        (static function (string $arquivo, array $dados): void {
            extract($dados, EXTR_SKIP);
            ob_start();
            require Config::raiz("cms/admin/telas/$arquivo.php");
            $conteudo = ob_get_clean();
            require Config::raiz('cms/admin/telas/_base.php');
        })($tela, $dados);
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
