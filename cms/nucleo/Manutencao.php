<?php

declare(strict_types=1);

namespace Cms;

/**
 * Com a manutenção ligada, os visitantes veem a página da pasta manutencao/ e só quem entrou no painel vê o site.
 *
 * O estado são arquivos, e não uma linha no banco, para o .htaccess do site também conseguir ler:
 *   dados/manutencao/ligada.txt   existe enquanto a manutenção está ligada
 *   dados/manutencao/CÓDIGO.txt   o código do cookie de quem pode ver o site
 */
final class Manutencao
{
    private const PASTA = 'dados/manutencao';
    private const COOKIE = 'cms_ver';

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
        setcookie(self::COOKIE, $codigo, [
            'path' => Site::base(),
            'secure' => Sessao::https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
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
            if ($nome !== 'ligada') {
                return $nome;
            }
        }

        return '';
    }

    private static function criar(string $nome): void
    {
        $pasta = Config::raiz(self::PASTA);
        $temPasta = is_dir($pasta) || @mkdir($pasta, 0755, true);
        if (!$temPasta || @file_put_contents(self::arquivo($nome), '') === false) {
            throw new Aviso(t('erro.manutencao_gravar'));
        }
    }

    private static function arquivo(string $nome): string
    {
        return Config::raiz(self::PASTA . "/$nome.txt");
    }
}
