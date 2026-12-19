<?php

declare(strict_types=1);

namespace Cms;

use Dotenv\Dotenv;

/** Pastas do site, senhas do mail/.env e escolhas do inc/painel/config.php (veja Lugares). */
final class Config
{
    /** A versão do painel. Ao mudar, escreva o que mudou no CHANGELOG.md. */
    public const VERSAO = '0.20.0';

    private static string $raiz = '';
    /** @var array<string, string|null> */
    private static array $valores = [];
    /** @var array<string, mixed> */
    private static array $painel = [];

    /**
     * @param array<string, string> $extra valores que passam na frente do .env (usado nos testes)
     * @param array<string, mixed> $painel idem, para o config.php
     */
    public static function iniciar(string $raiz, array $extra = [], array $painel = []): void
    {
        self::$raiz = rtrim(str_replace('\\', '/', $raiz), '/');
        $pastaDoEnv = self::raiz('mail');
        $env = is_file("$pastaDoEnv/.env") ? Dotenv::createArrayBacked($pastaDoEnv)->load() : [];
        self::$valores = $extra + $env;

        $escolhas = Lugares::config();
        self::$painel = $painel + ($escolhas !== '' ? require self::raiz($escolhas) : []);
        date_default_timezone_set(self::painel('fuso', 'America/Sao_Paulo'));
        Idiomas::definir(Idiomas::padrao());
    }

    /** Vale o mail/.env ou, se faltar lá, a variável do servidor. */
    public static function ler(string $nome, string $padrao = ''): string
    {
        $valor = self::$valores[$nome] ?? $_SERVER[$nome] ?? '';

        return is_string($valor) && $valor !== '' ? $valor : $padrao;
    }

    /** Uma escolha do config.php do site. */
    public static function painel(string $nome, mixed $padrao = null): mixed
    {
        return self::$painel[$nome] ?? $padrao;
    }

    public static function raiz(string $caminho = ''): string
    {
        return self::$raiz . ($caminho === '' ? '' : '/' . $caminho);
    }
}
