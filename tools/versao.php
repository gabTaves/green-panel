<?php

declare(strict_types=1);

/**
 * Grava o cms/versao.json: a versão, o contrato e o resumo de cada arquivo de cms/. Rode a cada versão, antes do
 * commit e da tag, e depois de qualquer mudança em cms/:
 *
 *   composer versao
 *
 * O composer test avisa quando ele está atrasado.
 */

use Cms\Versao;

require dirname(__DIR__) . '/cms/autoload.php';

$raiz = str_replace('\\', '/', dirname(__DIR__));
$versao = Versao::gerar($raiz);
file_put_contents("$raiz/" . Versao::ARQUIVO, Versao::emJson($versao));
echo 'cms/versao.json: versão ', $versao['versao'], ', ', count($versao['arquivos']), ' arquivos.', PHP_EOL;
