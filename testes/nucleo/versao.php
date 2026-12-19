<?php

declare(strict_types=1);

use Cms\Config;
use Cms\Lugares;
use Cms\Modulos;
use Cms\Versao;

/** O cms/versao.json e o lugar do que é do site (inc/painel/). */

/** Fora dos bancos: o arquivo do projeto precisa estar em dia com o código. */
function testarVersaoDoProjeto(string $projeto): void
{
    echo 'Versão do painel', PHP_EOL;
    $gravado = json_decode((string) @file_get_contents("$projeto/" . Versao::ARQUIVO), true);
    $agora = Versao::gerar($projeto);
    confere('o cms/versao.json está em dia (se não, rode composer versao)', $gravado === $agora);
    confere('com a versão do Config', ($gravado['versao'] ?? '') === Config::VERSAO);
    $contratos = [$gravado['contrato'] ?? 0, $gravado['contrato_minimo'] ?? 0];
    confere('e os contratos do Config', $contratos === [Config::CONTRATO, Config::CONTRATO_MINIMO]);
    $comQuebraDoWindows = "$projeto/testes/tmp/quebra.txt";
    @mkdir(dirname($comQuebraDoWindows), 0755, true);
    file_put_contents($comQuebraDoWindows, "a\r\nb\n");
    $mesmoResumo = Versao::resumo($comQuebraDoWindows) === hash('sha256', "a\nb\n");
    confere('a quebra de linha do FTP não muda o resumo', $mesmoResumo);
    unlink($comQuebraDoWindows);
}

function testarLugares(string $site): void
{
    echo 'Lugar do que é do site', PHP_EOL;
    Versao::esquecer();
    confere('sem config do site, vale o modelo', Lugares::config() === Lugares::MODELO_DO_CONFIG);
    confere('o site de teste tem os arquivos do painel inteiros', Versao::conferir() === [
        'faltam' => [], 'sobram' => [], 'diferem' => [],
    ]);
    testarArquivosForaDoLugar($site);
    testarModuloDoSite($site);
}

function testarArquivosForaDoLugar(string $site): void
{
    $mudado = "$site/cms/nucleo/Datas.php";
    $original = (string) file_get_contents($mudado);
    file_put_contents($mudado, "$original\n// mudado à mão\n");
    file_put_contents("$site/cms/sobrou.php", '<?php');
    rename("$site/cms/nucleo/Mapa.php", "$site/Mapa.php");
    $conferencia = Versao::conferir();
    confere('acha o arquivo mudado', $conferencia['diferem'] === ['cms/nucleo/Datas.php']);
    confere('o que sobra', $conferencia['sobram'] === ['cms/sobrou.php']);
    confere('e o que falta', $conferencia['faltam'] === ['cms/nucleo/Mapa.php']);
    file_put_contents($mudado, str_replace("\n", "\r\n", $original));
    unlink("$site/cms/sobrou.php");
    rename("$site/Mapa.php", "$site/cms/nucleo/Mapa.php");
    confere('quebra de linha do Windows não conta como mudança', Versao::conferir()['diferem'] === []);
    file_put_contents($mudado, $original);

    copy("$site/cms/config.exemplo.php", "$site/cms/config.php");
    mkdir("$site/cms/modulos/vagas");
    confere('um site antigo usa o cms/config.php', Lugares::config() === Lugares::CONFIG_ANTIGO);
    confere('e avisa do que está fora do lugar', Lugares::antigos() === ['cms/config.php', 'cms/modulos/vagas']);
    confere('sem contar como sobra', Versao::conferir()['sobram'] === []);
    is_dir("$site/inc/painel") || mkdir("$site/inc/painel", 0755, true);
    copy("$site/cms/config.exemplo.php", "$site/inc/painel/config.php");
    confere('com o inc/painel/config.php, vale ele', Lugares::config() === 'inc/painel/config.php');
    unlink("$site/cms/config.php");
    unlink("$site/inc/painel/config.php");
    rmdir("$site/cms/modulos/vagas");
}

function testarModuloDoSite(string $site): void
{
    $pasta = "$site/inc/painel/modulos/mapa";
    mkdir($pasta, 0755, true);
    $proprio = str_replace("'nome' => 'Mapa'", "'nome' => 'Mapa do site'", (string) file_get_contents(
        "$site/cms/modulos/mapa/modulo.php"
    ));
    file_put_contents("$pasta/modulo.php", $proprio);
    $doSite = Lugares::pastaDoModulo('mapa') === 'inc/painel/modulos/mapa';
    confere('um módulo do site com o nome de um padrão vale no lugar dele', $doSite);
    confere('na lista dos módulos, uma vez só', count(array_keys(Lugares::modulos(), 'mapa', true)) === 1);
    confere('e o painel lê o do site', str_contains(Modulos::doSite()['mapa']['nome'] ?? '', 'do site'));
    unlink("$pasta/modulo.php");
    rmdir($pasta);
}
