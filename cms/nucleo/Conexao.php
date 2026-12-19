<?php

declare(strict_types=1);

namespace Cms;

use PDO;

/** Abre a ligação com o banco, com as mesmas opções no SQLite e no MySQL. Quem usa é Banco::conectar(). */
final class Conexao
{
    public static function abrir(): PDO
    {
        $opcoes = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        return Config::ler('CMS_DB', 'sqlite') === 'mysql' ? self::mysql($opcoes) : self::sqlite($opcoes);
    }

    /** @param array<int, mixed> $opcoes */
    private static function mysql(array $opcoes): PDO
    {
        $servidor = Config::ler('CMS_DB_HOST', 'localhost');
        $banco = Config::ler('CMS_DB_NAME');
        // atualizar() conta as linhas encontradas, como no SQLite, e não só as que mudaram
        $contarEncontradas = PHP_VERSION_ID >= 80400 ? \Pdo\Mysql::ATTR_FOUND_ROWS : PDO::MYSQL_ATTR_FOUND_ROWS;

        $pdo = new PDO(
            "mysql:host=$servidor;dbname=$banco;charset=utf8mb4",
            Config::ler('CMS_DB_USER'),
            Config::ler('CMS_DB_PASS'),
            $opcoes + [$contarEncontradas => true]
        );
        $pdo->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES'");

        return $pdo;
    }

    /** @param array<int, mixed> $opcoes */
    private static function sqlite(array $opcoes): PDO
    {
        $pdo = new PDO('sqlite:' . Config::raiz('dados/cms.sqlite'), null, null, $opcoes);
        $pdo->exec('PRAGMA busy_timeout = 5000'); // espera até 5 segundos se outra pessoa estiver salvando

        return $pdo;
    }
}
