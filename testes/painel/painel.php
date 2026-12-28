<?php

declare(strict_types=1);

/** O painel no navegador, do primeiro acesso à saída. Cada área fica num arquivo desta pasta. */

/** O painel usado por duas pessoas: "admin", que é administrador, e "edu", que é editor. */
function testarPainel(string $site): void
{
    echo 'Painel no navegador', PHP_EOL;
    $navegador = new Navegador($site);
    $senha = bin2hex(random_bytes(8));
    try {
        testarPrimeiroAcesso($navegador, $site, $senha);
        testarPapeis($navegador, $senha);
        $imagem = testarEnvioDeImagem($navegador);
        testarPaginas($navegador);
        testarBanner($navegador, $imagem);
        testarContato($navegador);
        testarGaleria($navegador, $imagem);
        testarAgenda($navegador);
        testarMapaNoSite($navegador);
        testarPopup($navegador);
        testarImagemEmUso($navegador, $imagem);
        testarModulos($navegador, $imagem);
        testarOpcoesDoModulo($navegador, $site, $imagem);
        testarGrupo($navegador, $site);
        testarPendencias($navegador, $imagem);
        testarCopias($navegador, $site);
        testarAtualizacaoNoPainel($navegador, $site);
        testarManutencao($navegador, $site);
        testarEmail($navegador, $site);
        testarIntegracoes($navegador);
        testarIdentidadeNoPainel($navegador, $site);
        testarArquivosNaTelaModulos($navegador, $site);
        testarPonteComOAlicerce($navegador, $site);
        testarBlocosSemOAlicerce($navegador, $site);
        testarTelas($navegador);
        testarSaida($navegador, $site, $senha);

        $erros = is_file($navegador->errosDoPhp()) ? trim(file_get_contents($navegador->errosDoPhp())) : '';
        confere('nenhum erro do PHP no caminho', $erros === '');
        echo $erros;
    } finally {
        $navegador->fechar();
    }
}

function testarTelas(Navegador $navegador): void
{
    $telas = [
        'inicio', 'imagens', 'conta', 'usuarios', 'usuario', 'usuario&id=2', 'modulos', 'copias', 'registro',
        'atualizar', 'email', 'no-ar',
        'modulo&m=banner', 'item&m=banner',
        'modulo&m=galeria', 'item&m=galeria&id=1',
        'modulo&m=agenda', 'item&m=agenda',
        'modulo&m=popup', 'item&m=popup',
        'item&m=contato&id=1', 'item&m=mapa&id=1',
    ];
    foreach ($telas as $tela) {
        $resposta = $navegador->abrir('admin', "?p=$tela");
        confere("abre a tela $tela", $resposta['codigo'] === 200 && str_contains($resposta['texto'], '</html>'));
    }
    confere('tela inexistente responde 404', $navegador->abrir('admin', '?p=nada')['codigo'] === 404);
}
