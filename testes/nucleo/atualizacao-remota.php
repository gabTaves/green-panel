<?php

declare(strict_types=1);

use Cms\GitHub;
use Cms\PacoteDoPainel;
use Cms\Versao;

/** A leitura da release do GitHub e a instalação de um pacote assinado, sem rede. */

function testarAtualizacaoRemota(string $site): void
{
    echo 'Atualização pelo GitHub', PHP_EOL;
    testarLeituraDaRelease();
    testarInstalacaoDePacoteAssinado($site);
}

function testarLeituraDaRelease(): void
{
    $dados = [
        'tag_name' => 'v9.9.9',
        'body' => "Mudou uma coisa.\nMudou outra.",
        'html_url' => 'https://github.com/gabTaves/green-panel/releases/tag/v9.9.9',
        'published_at' => '2026-12-28T12:00:00Z',
        'assets' => [
            [
                'name' => 'green-panel-9.9.9.zip',
                'browser_download_url' => 'https://github.com/gabTaves/green-panel/releases/download/'
                    . 'v9.9.9/green-panel-9.9.9.zip',
            ],
            [
                'name' => 'green-panel-9.9.9.zip.sig',
                'browser_download_url' => 'https://github.com/gabTaves/green-panel/releases/download/'
                    . 'v9.9.9/green-panel-9.9.9.zip.sig',
            ],
        ],
    ];
    $lida = GitHub::interpretar($dados);
    confere('lê a versão, o pacote e a assinatura da release', $lida['versao'] === '9.9.9'
        && str_ends_with($lida['pacote'], 'green-panel-9.9.9.zip')
        && str_ends_with($lida['assinatura'], 'green-panel-9.9.9.zip.sig'));
    confere('e as notas da versão', str_contains($lida['notas'], 'Mudou outra.'));
    $semAssinatura = $dados;
    $semAssinatura['assets'] = [$dados['assets'][0]];
    recusa('recusa uma release sem a assinatura', static fn () => GitHub::interpretar($semAssinatura));
    $foraDoGitHub = $dados;
    $foraDoGitHub['assets'][0]['browser_download_url'] = 'http://exemplo.com/pacote.zip';
    recusa('e um endereço que não é do GitHub', static fn () => GitHub::interpretar($foraDoGitHub));
}

function testarInstalacaoDePacoteAssinado(string $site): void
{
    $base = "$site/dados/teste-atualizacao-remota";
    apagarPasta($base);
    mkdir("$base/cms", 0755, true);
    mkdir("$base/inc", 0755, true);
    file_put_contents("$base/inc/painel.php", "<?php\nconst CONTRATO_DO_PAINEL = 2;\n");
    file_put_contents("$base/cms/antigo.txt", "antigo\n");

    $configuracao = '';
    foreach (
        [dirname(PHP_BINARY) . '/extras/ssl/openssl.cnf', 'C:/xampp/php/extras/ssl/openssl.cnf',
        '/etc/ssl/openssl.cnf'] as $caminho
    ) {
        if (is_file($caminho)) {
            $configuracao = $caminho;
            break;
        }
    }
    $opcoes = ['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
    if ($configuracao !== '') {
        $opcoes['config'] = $configuracao;
    }
    $chave = openssl_pkey_new($opcoes);
    if ($chave === false) {
        confere('gera a chave de teste do OpenSSL', false);

        return;
    }
    $publica = openssl_pkey_get_details($chave)['key'];
    $versao = '9.9.9';
    $manifesto = [
        'versao' => $versao,
        'contrato' => 2,
        'contrato_minimo' => 1,
        'arquivos' => ['cms/novo.txt' => hash('sha256', "novo\n")],
    ];
    $zipArquivo = "$base/pacote.zip";
    $zip = new ZipArchive();
    if ($zip->open($zipArquivo, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        confere('cria o zip de teste', false);

        return;
    }
    $zip->addFromString('cms/versao.json', json_encode($manifesto));
    $zip->addFromString('cms/novo.txt', "novo\n");
    $zip->close();
    openssl_sign((string) file_get_contents($zipArquivo), $assinatura, $chave, OPENSSL_ALGO_SHA256);
    $assinaturaArquivo = "$zipArquivo.sig";
    file_put_contents($assinaturaArquivo, base64_encode($assinatura) . "\n");
    $assinaturaRuim = "$base/ruim.sig";
    file_put_contents($assinaturaRuim, base64_encode(str_repeat('x', 256)) . "\n");

    recusa(
        'recusa uma assinatura que não confere',
        static fn () => PacoteDoPainel::instalar($base, $zipArquivo, $assinaturaRuim, $versao, $publica),
    );
    confere('e a cms/ antiga fica onde estava', is_file("$base/cms/antigo.txt"));
    file_put_contents("$base/inc/painel.php", "<?php\nconst CONTRATO_DO_PAINEL = 9;\n");
    recusa(
        'recusa um pacote que não cumpre o contrato do site',
        static fn () => PacoteDoPainel::instalar($base, $zipArquivo, $assinaturaArquivo, $versao, $publica),
    );
    file_put_contents("$base/inc/painel.php", "<?php\nconst CONTRATO_DO_PAINEL = 2;\n");

    $resultado = PacoteDoPainel::instalar($base, $zipArquivo, $assinaturaArquivo, $versao, $publica);
    confere('com a assinatura certa, troca a pasta cms/', is_file("$base/cms/novo.txt")
        && !is_file("$base/cms/antigo.txt"));
    confere('e diz a versão e quantos arquivos vieram', $resultado['versao'] === $versao
        && $resultado['arquivos'] === 1);
    confere('guarda a cms/ antiga na cópia', is_file("$base/{$resultado['copia']}/cms/antigo.txt"));
    confere('e o banco também', count(glob("$base/{$resultado['copia']}/banco.*") ?: []) === 1);
    confere(
        'os arquivos do pacote batem com o cms/versao.json',
        Versao::resumo("$base/cms/novo.txt") === $manifesto['arquivos']['cms/novo.txt']
    );
    confere('não sobra pasta temporária de extração', count(glob("$base/dados/atualizacoes/nova-*") ?: []) === 0);

    $volta = "$site/dados/teste-volta-cms";
    apagarPasta($volta);
    mkdir("$volta/cms", 0755, true);
    mkdir("$volta/copia", 0755, true);
    file_put_contents("$volta/cms/marca.txt", "antiga\n");
    recusa(
        'recusa a troca se a pasta nova não entrar',
        static fn () => PacoteDoPainel::trocarCms($volta, "$volta/nao-existe", "$volta/copia"),
    );
    confere('e a cms/ antiga volta ao lugar', is_file("$volta/cms/marca.txt"));
    apagarPasta($volta);
    apagarPasta($base);
}
