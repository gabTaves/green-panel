<?php

declare(strict_types=1);

/**
 * Testes do núcleo: composer test
 *
 * Roda tudo no SQLite e repete no MySQL, se houver um no computador (o do XAMPP, usuário root sem senha;
 * outro: CMS_TESTE_MYSQL_USER e CMS_TESTE_MYSQL_PASS). Usa só uma pasta e um banco temporários, apagados no fim.
 */

use Cms\Aviso;
use Cms\Banco;

require dirname(__DIR__) . '/vendor/autoload.php';
require __DIR__ . '/nucleo.php';
require __DIR__ . '/imagens.php';
require __DIR__ . '/painel.php';

$erros = 0;

function confere(string $nome, bool $certo): void
{
    global $erros;
    echo $certo ? '  ok    ' : '  ERRO  ', $nome, PHP_EOL;
    $erros += $certo ? 0 : 1;
}

/** A tarefa precisa falhar com este tipo de erro. */
function recusa(string $nome, callable $tarefa, string $tipo = Aviso::class): void
{
    try {
        $tarefa();
        confere("$nome (não recusou)", false);
    } catch (Throwable $erro) {
        confere($nome . ($erro instanceof $tipo ? '' : ': ' . $erro->getMessage()), $erro instanceof $tipo);
    }
}

function apagarPasta(string $pasta): void
{
    if (!is_dir($pasta)) {
        return;
    }
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($pasta, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $item) {
        $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }
    rmdir($pasta);
}

/** Monta um site de teste com uma cópia do CMS e um módulo de exemplo. */
function montarSite(string $site, string $env): void
{
    apagarPasta($site);
    $origem = dirname(__DIR__);
    foreach (['cms', 'uploads'] as $pasta) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$origem/$pasta", FilesystemIterator::SKIP_DOTS)) as $arquivo) {
            $caminho = str_replace('\\', '/', substr($arquivo->getPathname(), strlen($origem) + 1));
            if ($pasta === 'uploads' && basename($caminho) !== '.htaccess') {
                continue;
            }
            is_dir(dirname("$site/$caminho")) || mkdir(dirname("$site/$caminho"), 0755, true);
            copy($arquivo->getPathname(), "$site/$caminho");
        }
    }
    copy("$origem/index.php", "$site/index.php");
    foreach (['dados', 'mail', 'vendor', 'cms/modulos/exemplo/migracoes'] as $pasta) {
        mkdir("$site/$pasta", 0755, true);
    }
    file_put_contents("$site/mail/.env", $env);
    copy(__DIR__ . '/exemplo/autoload.php', "$site/vendor/autoload.php");
    copy(__DIR__ . '/exemplo/001_criar.php', "$site/cms/modulos/exemplo/migracoes/001_criar.php");
}

$tmp = str_replace('\\', '/', __DIR__) . '/tmp';
$bancos = ['SQLite' => "CMS_DB=sqlite\nCMS_EMAIL=arquivo\n"];
$usuario = getenv('CMS_TESTE_MYSQL_USER') ?: 'root';
$chave = getenv('CMS_TESTE_MYSQL_PASS') ?: '';
$mysql = null;
$nomeBanco = 'cms_teste_' . bin2hex(random_bytes(4));
try {
    $mysql = new PDO('mysql:host=127.0.0.1', $usuario, $chave, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]);
    $bancos['MySQL'] = "CMS_DB=mysql\nCMS_DB_HOST=127.0.0.1\nCMS_DB_NAME=$nomeBanco\nCMS_DB_USER=$usuario\nCMS_DB_PASS=\"$chave\"\nCMS_EMAIL=arquivo\n";
} catch (PDOException) {
    echo 'MySQL não encontrado neste computador: testando só com SQLite.', PHP_EOL;
}

try {
    foreach ($bancos as $nome => $env) {
        echo PHP_EOL, "== $nome ==", PHP_EOL;
        foreach (['nucleo', 'painel'] as $parte) {
            // Cada parte começa com um banco vazio
            if ($nome === 'MySQL') {
                $mysql->exec("DROP DATABASE IF EXISTS $nomeBanco");
                $mysql->exec("CREATE DATABASE $nomeBanco");
            }
            if ($parte === 'nucleo') {
                montarSite("$tmp/site", $env);
                testarNucleo("$tmp/site");
                testarImagens("$tmp/site");
                Banco::desconectar();
                $amostras = array_map('file_get_contents', ['logo.png' => "$tmp/site/logo.png", 'falsa.jpg' => "$tmp/site/falsa.jpg"]);
            } else {
                montarSite("$tmp/site", $env);
                foreach ($amostras as $arquivo => $conteudo) {
                    file_put_contents("$tmp/site/$arquivo", $conteudo);
                }
                testarPainel("$tmp/site");
            }
        }
    }
} finally {
    Banco::desconectar();
    if ($mysql) {
        $mysql->exec("DROP DATABASE IF EXISTS $nomeBanco");
    }
    apagarPasta($tmp);
}

echo PHP_EOL, $erros ? "$erros com erro." : 'Tudo certo.', PHP_EOL;
exit($erros ? 1 : 0);
