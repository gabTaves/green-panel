<?php

declare(strict_types=1);

use Cms\Aviso;

function confere(string $nome, bool $certo): void
{
    echo $certo ? '  ok    ' : '  ERRO  ', $nome, PHP_EOL;
    if (!$certo) {
        errosEncontrados(1);
    }
}

/** Quantos testes falharam até aqui. */
function errosEncontrados(int $somar = 0): int
{
    static $erros = 0;

    return $erros += $somar;
}

/** A tarefa precisa falhar com este tipo de erro. */
function recusa(string $nome, callable $tarefa, string $tipo = Aviso::class): void
{
    try {
        $tarefa();
        confere("$nome (não recusou)", false);
    } catch (Throwable $erro) {
        $certo = $erro instanceof $tipo;
        confere($certo ? $nome : "$nome: {$erro->getMessage()}", $certo);
    }
}

/** Monta um site de teste com uma cópia do painel e um módulo de exemplo. */
function montarSite(string $site, string $env): void
{
    apagarPasta($site);
    $projeto = dirname(__DIR__);
    foreach (arquivosDaPasta("$projeto/cms") as $arquivo) {
        $destino = $site . substr($arquivo->getPathname(), strlen($projeto));
        if (!is_dir(dirname($destino))) {
            mkdir(dirname($destino), 0755, true);
        }
        copy($arquivo->getPathname(), $destino);
    }
    foreach (['dados', 'mail', 'vendor', 'inc/painel/modulos/exemplo/migracoes'] as $pasta) {
        mkdir("$site/$pasta", 0755, true);
    }
    copy("$projeto/index.php", "$site/index.php");
    copy(__DIR__ . '/exemplo/autoload.php', "$site/vendor/autoload.php");
    copy(__DIR__ . '/exemplo/001_criar.php', "$site/inc/painel/modulos/exemplo/migracoes/001_criar.php");
    file_put_contents("$site/mail/.env", $env);
}

function apagarPasta(string $pasta): void
{
    if (!is_dir($pasta)) {
        return;
    }
    foreach (arquivosDaPasta($pasta, true) as $item) {
        if ($item->isDir()) {
            rmdir($item->getPathname());
        } else {
            unlink($item->getPathname());
        }
    }
    rmdir($pasta);
}

/** @return iterable<SplFileInfo> com as pastas, cada uma vem depois do que está dentro dela */
function arquivosDaPasta(string $pasta, bool $comPastas = false): iterable
{
    $itens = new RecursiveDirectoryIterator($pasta, FilesystemIterator::SKIP_DOTS);
    $modo = $comPastas ? RecursiveIteratorIterator::CHILD_FIRST : RecursiveIteratorIterator::LEAVES_ONLY;

    return new RecursiveIteratorIterator($itens, $modo);
}

function conectarMysqlDeTeste(): ?PDO
{
    try {
        return new PDO('mysql:host=127.0.0.1', usuarioDoMysql(), senhaDoMysql(), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 3,
        ]);
    } catch (PDOException) {
        echo 'MySQL não encontrado neste computador: testando só com SQLite.', PHP_EOL;

        return null;
    }
}

/**
 * O mail/.env de cada banco testado.
 *
 * @return array<string, string>
 */
function configuracoesDeTeste(string $bancoMysql): array
{
    $configuracoes = ['SQLite' => "CMS_DB=sqlite\nCMS_EMAIL=arquivo\n"];
    if ($bancoMysql !== '') {
        $configuracoes['MySQL'] = implode("\n", [
            'CMS_DB=mysql',
            'CMS_DB_HOST=127.0.0.1',
            "CMS_DB_NAME=$bancoMysql",
            'CMS_DB_USER=' . usuarioDoMysql(),
            'CMS_DB_PASS="' . senhaDoMysql() . '"',
            'CMS_EMAIL=arquivo',
        ]);
    }

    return $configuracoes;
}

function usuarioDoMysql(): string
{
    return getenv('CMS_TESTE_MYSQL_USER') ?: 'root';
}

function senhaDoMysql(): string
{
    return getenv('CMS_TESTE_MYSQL_PASS') ?: '';
}
