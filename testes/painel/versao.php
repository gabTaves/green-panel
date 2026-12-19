<?php

declare(strict_types=1);

/** A tela Módulos avisa quando os arquivos do painel no servidor não batem com o cms/versao.json. */

function testarArquivosNaTelaModulos(Navegador $navegador, string $site): void
{
    $inteira = $navegador->abrir('admin', '?p=modulos')['texto'];
    confere('com o painel inteiro, a tela Módulos não avisa nada', !str_contains($inteira, 'class="aviso erro"'));

    $arquivo = "$site/cms/nucleo/Datas.php";
    $original = (string) file_get_contents($arquivo);
    file_put_contents($arquivo, "$original\n// mudado no servidor\n");
    copy("$site/cms/config.exemplo.php", "$site/cms/config.php");
    $tela = $navegador->abrir('admin', '?p=modulos')['texto'];
    confere('avisa do arquivo diferente da versão', str_contains($tela, 'cms/nucleo/Datas.php'));
    confere('e do config.php fora do lugar', str_contains($tela, 'ainda está em cms/: cms/config.php'));
    confere('o editor não abre a tela', $navegador->abrir('edu', '?p=modulos')['destino'] === '?p=inicio');
    file_put_contents($arquivo, $original);
    unlink("$site/cms/config.php");
}
