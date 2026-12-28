<?php

declare(strict_types=1);

/**
 * Prepara o pacote e a assinatura de uma versão do painel para subir num Release do GitHub.
 *
 *   composer release
 *
 * Gera _backup/releases/green-panel-<versão>.zip e o .sig. A chave privada fica fora do git, em
 * _backup/chaves/chave-privada-das-atualizacoes.pem, ou no caminho de GREEN_PANEL_CHAVE_PRIVADA. Não
 * troque nem perca essa chave: os sites já instalados só aceitam atualizações assinadas por ela.
 */

use Cms\Config;
use Cms\Versao;

require dirname(__DIR__) . '/cms/autoload.php';

$raiz = str_replace('\\', '/', dirname(__DIR__));
$gerado = Versao::gerar($raiz);
$gravado = json_decode((string) @file_get_contents("$raiz/" . Versao::ARQUIVO), true);
if ($gravado !== $gerado) {
    fwrite(STDERR, "O cms/versao.json está atrasado. Rode composer versao antes de preparar o release.\n");
    exit(1);
}

$versao = Config::VERSAO;
$pasta = $argv[1] ?? (getenv('GREEN_PANEL_RELEASE_DIR') ?: "$raiz/_backup/releases");
if (!is_dir($pasta) && !mkdir($pasta, 0755, true) && !is_dir($pasta)) {
    fwrite(STDERR, "Não foi possível criar a pasta $pasta.\n");
    exit(1);
}
$arquivoZip = rtrim(str_replace('\\', '/', $pasta), '/') . "/green-panel-$versao.zip";
@unlink($arquivoZip);
@unlink("$arquivoZip.sig");

$zip = new ZipArchive();
if ($zip->open($arquivoZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    fwrite(STDERR, "Não foi possível criar $arquivoZip.\n");
    exit(1);
}
$arquivos = [];
$itens = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator("$raiz/cms", FilesystemIterator::SKIP_DOTS),
);
foreach ($itens as $item) {
    $caminho = str_replace('\\', '/', $item->getPathname());
    $relativo = substr($caminho, strlen($raiz) + 1);
    if ($relativo === 'cms/config.php') {
        continue; // escolhas de um site, nunca vão no pacote
    }
    $zip->addFile($caminho, $relativo);
    $arquivos[] = $relativo;
}
sort($arquivos);
if (!$zip->close()) {
    fwrite(STDERR, "Não foi possível gravar $arquivoZip.\n");
    exit(1);
}

$caminhoDaChave = getenv('GREEN_PANEL_CHAVE_PRIVADA')
    ?: "$raiz/_backup/chaves/chave-privada-das-atualizacoes.pem";
$chave = @openssl_pkey_get_private((string) @file_get_contents($caminhoDaChave));
if ($chave === false) {
    fwrite(STDERR, "Não abri a chave privada em $caminhoDaChave.\n");
    while ($erro = openssl_error_string()) {
        fwrite(STDERR, "  $erro\n");
    }
    exit(1);
}
$assinatura = '';
if (!openssl_sign((string) file_get_contents($arquivoZip), $assinatura, $chave, OPENSSL_ALGO_SHA256)) {
    fwrite(STDERR, "Não foi possível assinar o pacote.\n");
    exit(1);
}
file_put_contents("$arquivoZip.sig", base64_encode($assinatura) . "\n");

$publica = (string) @file_get_contents("$raiz/cms/chave-publica-das-atualizacoes.pem");
if (openssl_verify((string) file_get_contents($arquivoZip), $assinatura, $publica, OPENSSL_ALGO_SHA256) !== 1) {
    fwrite(STDERR, "A assinatura não confere com a chave pública do painel.\n");
    exit(1);
}

echo 'Pacote: ', $arquivoZip, ' (', count($arquivos), " arquivos, ", filesize($arquivoZip), " bytes)\n";
echo 'Assinatura: ', $arquivoZip, ".sig\n";
echo 'sha256: ', hash_file('sha256', $arquivoZip), "\n";
echo "Suba os dois arquivos num Release do GitHub com a tag v$versao.\n";
