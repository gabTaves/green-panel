<?php

declare(strict_types=1);

/**
 * Testes do painel: composer test
 *
 * Roda tudo no SQLite e repete no MySQL, se houver um no computador (o do XAMPP, usuário root sem senha;
 * outro: CMS_TESTE_MYSQL_USER e CMS_TESTE_MYSQL_PASS). Usa só uma pasta e um banco temporários, apagados no fim.
 */

use Cms\Banco;

require dirname(__DIR__) . '/cms/autoload.php';
require __DIR__ . '/ajudantes.php';
require __DIR__ . '/navegador.php';
require __DIR__ . '/escrita.php';
require __DIR__ . '/imagens.php';
// Um arquivo por área, nas pastas nucleo/ (sem navegador) e painel/ (com o navegador)
foreach ([...glob(__DIR__ . '/nucleo/*.php'), ...glob(__DIR__ . '/painel/*.php')] as $arquivoDeTeste) {
    require $arquivoDeTeste;
}

$tmp = str_replace('\\', '/', __DIR__) . '/tmp';
$site = "$tmp/site";
$bancoDeTeste = 'cms_teste_' . bin2hex(random_bytes(4));
$mysql = conectarMysqlDeTeste();

testarEscrita(str_replace('\\', '/', dirname(__DIR__)));
testarVersaoDoProjeto(str_replace('\\', '/', dirname(__DIR__)));
try {
    foreach (configuracoesDeTeste($mysql ? $bancoDeTeste : '') as $nome => $env) {
        echo PHP_EOL, "== $nome ==", PHP_EOL;
        $esvaziar = static function () use ($mysql, $bancoDeTeste): void {
            if ($mysql) {
                $mysql->exec("DROP DATABASE IF EXISTS $bancoDeTeste");
                $mysql->exec("CREATE DATABASE $bancoDeTeste");
            }
        };

        $esvaziar();
        montarSite($site, $env);
        testarNucleo($site);
        testarAtualizacao($site);
        testarImagens($site);
        Banco::desconectar();
        // O painel começa de um site vazio, mas usa as imagens criadas acima
        $amostras = ['logo.png', 'falsa.jpg'];
        foreach ($amostras as $amostra) {
            rename("$site/$amostra", "$tmp/$amostra");
        }

        $esvaziar();
        montarSite($site, $env);
        foreach ($amostras as $amostra) {
            rename("$tmp/$amostra", "$site/$amostra");
        }
        testarPainel($site);
    }
} finally {
    Banco::desconectar();
    if ($mysql) {
        $mysql->exec("DROP DATABASE IF EXISTS $bancoDeTeste");
    }
    apagarPasta($tmp);
}

$erros = errosEncontrados();
echo PHP_EOL, $erros ? "$erros com erro." : 'Tudo certo.', PHP_EOL;
exit($erros ? 1 : 0);
