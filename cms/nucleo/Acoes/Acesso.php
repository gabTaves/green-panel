<?php

declare(strict_types=1);

namespace Cms\Acoes;

use Cms\Aviso;
use Cms\Banco;
use Cms\Config;
use Cms\Recuperacao;
use Cms\Registro;
use Cms\Resposta;
use Cms\Sessao;
use Cms\Tentativas;
use Cms\Usuarios;

use function Cms\post;
use function Cms\postSenha;
use function Cms\t;

/** Entrar, sair e tudo o que envolve a senha de quem usa o painel. */
final class Acesso
{
    public static function entrar(): void
    {
        Sessao::entrar(Usuarios::entrar(post('email'), postSenha('senha')));
        Registro::anotarEntrada();
        Resposta::ir('inicio');
    }

    public static function sair(): void
    {
        Sessao::sair();
        Sessao::avisar(t('aviso.saiu'));
        Resposta::ir('login');
    }

    /** Cria o primeiro administrador. O código prova que a pessoa tem acesso aos arquivos do site. */
    public static function primeiroAcesso(): void
    {
        if (!Tentativas::permitir(['primeiro-acesso:' . Tentativas::ip()])) {
            throw new Aviso(t('erro.tentativas'));
        }
        $arquivo = self::arquivoDoCodigo();
        $codigo = trim((string) file_get_contents($arquivo));
        if (!hash_equals($codigo, post('codigo'))) {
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
        Registro::anotarEntrada();
        Resposta::ir('inicio');
    }

    /** Arquivo com o código do primeiro acesso, criado quando ainda não há usuários. */
    public static function arquivoDoCodigo(): string
    {
        $arquivo = Config::raiz('dados/primeiro-acesso.txt');
        if (!is_file($arquivo)) {
            file_put_contents($arquivo, bin2hex(random_bytes(8)), LOCK_EX);
        }

        return $arquivo;
    }

    /** Pede o link por e-mail. A resposta é igual para quem tem e para quem não tem cadastro. */
    public static function esqueci(): void
    {
        $enderecoDoPainel = self::enderecoDoPainel();
        Sessao::avisar(t('aviso.link_enviado'));
        Resposta::ir('login');

        // Responde antes de enviar, quando a hospedagem permite: a demora não revela quem tem cadastro
        session_write_close();
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }
        Recuperacao::pedir(post('email'), $enderecoDoPainel);
    }

    /** Cria a senha nova com o código que chegou por e-mail. */
    public static function redefinir(): void
    {
        self::conferirRepeticao();
        Recuperacao::redefinir(post('codigo'), postSenha('senha'));
        Sessao::avisar(t('aviso.senha_nova'));
        Resposta::ir('login');
    }

    public static function trocarSenha(): void
    {
        $id = (int) Sessao::usuario()['id'];
        self::conferirRepeticao();
        if (!Usuarios::confereSenha($id, postSenha('atual'))) {
            throw new Aviso(t('erro.senha_atual'));
        }
        Usuarios::trocarSenha($id, postSenha('senha'));
        Sessao::entrar(Banco::um('cms_usuarios', ['id' => $id])); // os outros acessos caem, este continua
        Sessao::avisar(t('aviso.senha_trocada'));
        Resposta::ir('conta');
    }

    public static function conferirRepeticao(): void
    {
        if (postSenha('senha') !== postSenha('repetir')) {
            throw new Aviso(t('erro.senhas_diferentes'));
        }
    }

    /**
     * Vem do CMS_URL, porque o endereço do pedido pode ser forjado e levaria a pessoa a um site falso.
     * Só no próprio computador ele é aceito.
     */
    private static function enderecoDoPainel(): string
    {
        $site = rtrim(Config::ler('CMS_URL'), '/');
        if ($site !== '') {
            return "$site/cms/admin/";
        }
        $dominio = (string) ($_SERVER['HTTP_HOST'] ?? '');
        if (preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/D', $dominio)) {
            $protocolo = Sessao::https() ? 'https' : 'http';
            $caminho = strtok((string) $_SERVER['REQUEST_URI'], '?');

            return "$protocolo://$dominio$caminho";
        }
        error_log('cms: preencha CMS_URL no mail/.env para a recuperação de senha funcionar.');
        throw new Aviso(t('erro.sem_cms_url'));
    }
}
