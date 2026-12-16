<?php

declare(strict_types=1);

namespace Cms;

/** Pastas do site, senhas do mail/.env e escolhas do cms/config.php. */
final class Config
{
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
        $env = is_file(self::$raiz . '/mail/.env') ? \Dotenv\Dotenv::createArrayBacked(self::$raiz . '/mail')->load() : [];
        self::$valores = $extra + $env;
        $arquivo = self::$raiz . '/cms/config.php';
        self::$painel = $painel + (is_file($arquivo) ? require $arquivo : []);
        date_default_timezone_set(self::painel('fuso', 'America/Sao_Paulo'));
        Idiomas::definir(Idiomas::padrao());
    }

    /** Vale o mail/.env ou, se faltar lá, a variável do servidor. */
    public static function ler(string $nome, string $padrao = ''): string
    {
        $valor = self::$valores[$nome] ?? $_SERVER[$nome] ?? '';

        return is_string($valor) && $valor !== '' ? $valor : $padrao;
    }

    /** Uma escolha do cms/config.php. */
    public static function painel(string $nome, mixed $padrao = null): mixed
    {
        return self::$painel[$nome] ?? $padrao;
    }

    public static function raiz(string $caminho = ''): string
    {
        return self::$raiz . ($caminho === '' ? '' : '/' . $caminho);
    }
}
