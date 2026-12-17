<?php

declare(strict_types=1);

namespace Cms;

/**
 * Com a manutenção ligada, os visitantes veem a página da pasta manutencao/ e só quem entrou no painel vê o site.
 *
 * O estado são arquivos, e não uma linha no banco, para o .htaccess do site também conseguir ler:
 *   dados/manutencao/ligada.txt   existe enquanto a manutenção está ligada
 *   dados/manutencao/CÓDIGO.txt   o código do cookie de quem pode ver o site
 *
 * O link da equipe é um desses códigos, marcado com "equipe" dentro do arquivo. Quem abre o link recebe o cookie
 * e vê o site sem entrar no painel. Apagar o arquivo desativa o link e o acesso de quem já tinha aberto.
 */
final class Manutencao
{
    private const PASTA = 'dados/manutencao';
    private const COOKIE = 'cms_ver';
    private const EQUIPE = 'equipe';
    private const DIAS_DA_EQUIPE = 30;

    /** Sem a página para mostrar aos visitantes, não há o que ligar. */
    public static function temPagina(): bool
    {
        return (bool) glob(Config::raiz('manutencao/index.*'));
    }

    public static function ligada(): bool
    {
        return is_file(self::arquivo('ligada'));
    }

    public static function ligar(): void
    {
        if (!self::temPagina()) {
            throw new Aviso(t('erro.sem_pagina_manutencao'));
        }
        self::criar('ligada');
        self::liberarNavegador();
    }

    public static function desligar(): void
    {
        foreach (glob(Config::raiz(self::PASTA . '/*.txt')) ?: [] as $arquivo) {
            @unlink($arquivo);
        }
        if (self::ligada()) {
            throw new Aviso(t('erro.manutencao_gravar'));
        }
    }

    /** Chame só para quem entrou no painel: dá ao navegador o cookie que abre o site. */
    public static function liberarNavegador(): void
    {
        if (!self::ligada() || self::podeVer()) {
            return;
        }
        $codigo = self::codigo();
        if ($codigo === '') {
            $codigo = bin2hex(random_bytes(16));
            self::criar($codigo);
        }
        self::darCookie($codigo, 0);
    }

    /** $expira 0 vale até fechar o navegador. */
    private static function darCookie(string $codigo, int $expira): void
    {
        setcookie(self::COOKIE, $codigo, [
            'expires' => $expira,
            'path' => Site::base(),
            'secure' => Sessao::https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    /** O código do link da equipe, ou vazio quando não há link. */
    public static function linkDaEquipe(): string
    {
        foreach (glob(Config::raiz(self::PASTA . '/*.txt')) ?: [] as $arquivo) {
            if (self::daEquipe($arquivo)) {
                return basename($arquivo, '.txt');
            }
        }

        return '';
    }

    public static function criarLinkDaEquipe(): void
    {
        if (self::ligada() && self::linkDaEquipe() === '') {
            self::criar(bin2hex(random_bytes(16)), self::EQUIPE);
        }
    }

    public static function apagarLinkDaEquipe(): void
    {
        $codigo = self::linkDaEquipe();
        if ($codigo !== '') {
            @unlink(self::arquivo($codigo));
        }
    }

    /** Quem abre o link da equipe recebe o cookie que abre o site. Devolve se o código valia. */
    public static function entrarPeloLink(string $codigo): bool
    {
        $valido = preg_match('/^[a-f0-9]{32}$/D', $codigo) === 1 && self::daEquipe(self::arquivo($codigo));
        if (!$valido || !self::ligada()) {
            return false;
        }
        self::darCookie($codigo, time() + self::DIAS_DA_EQUIPE * 86400);

        return true;
    }

    /** Chamado pelo cms/site.php. Se o .htaccess do site não desviou o visitante, é aqui que ele é barrado. */
    public static function atenderVisitante(): void
    {
        if (PHP_SAPI === 'cli' || !self::ligada()) {
            return;
        }
        header('Cache-Control: no-store'); // a hospedagem não pode guardar a página de um para mostrar ao outro
        if (!self::podeVer()) {
            header('Location: ' . Site::base() . 'manutencao/', true, 302);
            exit;
        }
    }

    private static function podeVer(): bool
    {
        $cookie = textoOuVazio($_COOKIE[self::COOKIE] ?? '');

        return preg_match('/^[a-f0-9]{32}$/D', $cookie) === 1 && is_file(self::arquivo($cookie));
    }

    private static function codigo(): string
    {
        foreach (glob(Config::raiz(self::PASTA . '/*.txt')) ?: [] as $arquivo) {
            $nome = basename($arquivo, '.txt');
            if ($nome !== 'ligada' && !self::daEquipe($arquivo)) {
                return $nome;
            }
        }

        return '';
    }

    private static function daEquipe(string $arquivo): bool
    {
        return is_file($arquivo) && trim((string) file_get_contents($arquivo)) === self::EQUIPE;
    }

    private static function criar(string $nome, string $conteudo = ''): void
    {
        $pasta = Config::raiz(self::PASTA);
        $temPasta = is_dir($pasta) || @mkdir($pasta, 0755, true);
        if (!$temPasta || @file_put_contents(self::arquivo($nome), $conteudo) === false) {
            throw new Aviso(t('erro.manutencao_gravar'));
        }
    }

    private static function arquivo(string $nome): string
    {
        return Config::raiz(self::PASTA . "/$nome.txt");
    }
}
