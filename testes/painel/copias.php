<?php

declare(strict_types=1);

use Cms\Atualizacao;
use Cms\Banco;
use Cms\Config;

/** As cópias do banco e a completa, e a atualização do painel vista no Registro e em Cópias. */

/** As cópias precisam servir para voltar: o teste abre cada uma e confere o que tem dentro. */
function testarCopias(Navegador $navegador, string $site): void
{
    Banco::conectar();
    $banners = Banco::buscar('mod_banner');
    $extensao = Banco::mysql() ? 'sql' : 'sqlite';
    Banco::desconectar();
    $doDia = date('Y-m-d') . ".$extensao";
    confere('copia o banco uma vez por dia', is_file("$site/dados/copias/$doDia"));

    unlink("$site/dados/copias/$doDia");
    for ($dia = 10; $dia <= 18; $dia++) {
        touch("$site/dados/copias/2020-01-$dia.$extensao");
    }
    $tela = $navegador->abrir('admin', '?p=copias')['texto'];
    preg_match_all('/name="arquivo" value="([^"]+)"/', $tela, $nomes);
    confere('guarda só as 7 últimas', count($nomes[1]) === 7 && $nomes[1][0] === $doDia);

    $doBanco = baixar($navegador, ['arquivo' => $doDia]);
    confere('a cópia do dia volta com o mesmo conteúdo', bannersDaCopia($doBanco, $site) === $banners);
    $fora = $navegador->enviar('admin', 'baixar-copia', ['arquivo' => '../chave-previa.txt']);
    confere('só baixa o que está na lista', str_contains($fora['texto'], 'não existe mais'));

    file_put_contents("$site/copia.zip", baixar($navegador, []));
    $zip = new ZipArchive();
    confere('a cópia completa é um .zip', $zip->open("$site/copia.zip") === true);
    $banco = (string) $zip->getFromName($extensao === 'sql' ? 'banco.sql' : 'dados/cms.sqlite');
    confere('com o banco', bannersDaCopia($banco, $site) === $banners);
    $nomes = array_map(static fn (int $i): string => $zip->getNameIndex($i), range(0, $zip->count() - 1));
    $fotos = preg_grep('#^uploads/#', $nomes);
    $iguais = array_filter($fotos, static fn (string $foto): bool =>
        $zip->getFromName($foto) === file_get_contents("$site/$foto"));
    confere('com todas as fotos', $fotos && $iguais === $fotos && count($fotos) === count(glob("$site/uploads/*/*/*")));
    confere('e como voltar a ela', str_contains((string) $zip->getFromName('LEIA-ME.txt'), 'uploads/'));
    $zip->close();
    confere('o .zip não fica no servidor', !glob("$site/dados/copias/*.{zip,tmp,parcial}", GLOB_BRACE));

    confere('editor não abre as cópias', $navegador->abrir('edu', '?p=copias')['destino'] === '?p=inicio');
    confere('nem baixa', $navegador->enviar('edu', 'baixar-copia')['destino'] === '?p=inicio');
}

/** Uma versão nova enviada por FTP chega ao banco na próxima vez que alguém abre o painel. */
function testarAtualizacaoNoPainel(Navegador $navegador, string $site): void
{
    Banco::conectar();
    $naInstalacao = Atualizacao::versaoGuardada() === Config::VERSAO;
    $semAnotar = Banco::contar('cms_registro', ['acao' => 'atualizou']) === 0;
    confere('a instalação guarda a versão, sem anotar atualização', $naInstalacao && $semAnotar);
    Banco::atualizar('cms_ajustes', ['valor' => '0.17.1'], ['nome' => 'versao_do_painel']);
    $extensao = Banco::mysql() ? 'sql' : 'sqlite';
    Banco::desconectar();

    $registro = $navegador->abrir('admin', '?p=registro&quem=sistema')['texto'];
    $frase = '<td>Painel atualizado de 0.17.1 para ' . Config::VERSAO . '</td>';
    confere('o registro mostra a atualização, feita pelo sistema', str_contains($registro, $frase));

    touch("$site/dados/copias/antes-da-0.17.1-2020-01-01-120000.$extensao");
    $tela = $navegador->abrir('admin', '?p=copias')['texto'];
    confere('a tela Cópias diz qual é a de antes de atualizar', str_contains($tela, 'Antes de atualizar para 0.17.1'));
}

/**
 * O corpo de um download. O servidor embutido do PHP às vezes fecha a conexão sem resposta (raro, e só no
 * Windows): uma segunda tentativa separa isso de uma falha do painel.
 *
 * @param array<string, string> $campos
 */
function baixar(Navegador $navegador, array $campos): string
{
    for ($tentativa = 1; $tentativa <= 2; $tentativa++) {
        $partes = explode("\r\n\r\n", $navegador->enviar('admin', 'baixar-copia', $campos)['texto'], 2);
        if (($partes[1] ?? '') !== '') {
            return $partes[1];
        }
    }

    return '';
}

/**
 * Volta a cópia para um banco vazio e lê os banners de lá.
 *
 * @return list<array<string, mixed>>
 */
function bannersDaCopia(string $copia, string $site): array
{
    $consulta = 'SELECT * FROM mod_banner ORDER BY id';
    if (str_starts_with($copia, 'SQLite format')) {
        file_put_contents("$site/volta.sqlite", $copia);

        return (new PDO("sqlite:$site/volta.sqlite"))->query($consulta)->fetchAll(PDO::FETCH_ASSOC);
    }
    $banco = 'cms_teste_volta_' . bin2hex(random_bytes(4));
    $mysql = conectarMysqlDeTeste();
    $mysql->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    try {
        $mysql->exec("CREATE DATABASE $banco");
        $mysql->exec("USE $banco");
        foreach (explode(";\n", rtrim($copia, ";\n")) as $comando) {
            $mysql->exec($comando);
        }

        $linhas = $mysql->prepare($consulta); // preparada, devolve os números como números
        $linhas->execute();

        return $linhas->fetchAll(PDO::FETCH_ASSOC);
    } finally {
        $mysql->exec("DROP DATABASE IF EXISTS $banco");
    }
}
