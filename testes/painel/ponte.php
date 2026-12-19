<?php

declare(strict_types=1);

/**
 * A ponte com o Alicerce (cms/alicerce.php), numa página de teste do site, e os blocos de cms('banner') para um
 * site sem o Alicerce: o exemplo de cms/exemplos/ e o do site, em inc/painel/blocos/, que vale no lugar dele.
 */

function testarPonteComOAlicerce(Navegador $navegador, string $site): void
{
    $pagina = <<<'PHP'
        <?php
        const CONTRATO_DO_PAINEL = 2;
        require __DIR__ . '/cms/alicerce.php';
        echo json_encode([
            'banners' => count(doPainel('banner')),
            'redes' => MODULO_DO_BLOCO['redes'],
            'semMarca' => comMarca('banner', [], '<p>x</p>'),
            'comDadosDaPagina' => comMarca('banner', ['itens' => []], '<p>x</p>'),
            'previa' => naPrevia(),
            'identidade' => array_keys(identidadeDoPainel()),
            'contato' => comPainel(['email' => 'do-site@exemplo.com'])['email'],
        ]);
        PHP;
    file_put_contents("$site/alicerce.php", $pagina);
    $lido = json_decode($navegador->pagina('alicerce.php'), true);
    confere('a ponte lê o que está publicado', ($lido['banners'] ?? 0) > 0);
    confere('e sabe de qual módulo cada bloco do Alicerce lê', ($lido['redes'] ?? '') === 'contato');
    confere('fora da prévia, o bloco fica sem marca', ($lido['semMarca'] ?? '') === '<p>x</p>' && !$lido['previa']);
    confere('a Identidade vem pronta para o header', ($lido['identidade'] ?? []) === ['icones', 'imagem', 'nome']);
    confere('com o Contato preenchido, o e-mail vem do painel', ($lido['contato'] ?? '') !== 'do-site@exemplo.com');

    $comErrosNaTela = "CONTRATO_DO_PAINEL = 9;\nini_set('display_errors', '1');"; // como faz o inc/inicio.php
    $comOutroContrato = str_replace('CONTRATO_DO_PAINEL = 2;', $comErrosNaTela, $pagina);
    file_put_contents("$site/alicerce.php", $comOutroContrato);
    $aviso = $navegador->pagina('alicerce.php');
    confere('um site de outro contrato recebe o aviso', str_contains($aviso, 'O site espera o contrato 9 do painel'));
    unlink("$site/alicerce.php");
    // O aviso foi também para o registro de erros, que o fim dos testes confere: ele era esperado
    $registro = $navegador->errosDoPhp();
    $doAviso = '/^.*O site espera o contrato 9 do painel.*\R?/m';
    file_put_contents($registro, (string) preg_replace($doAviso, '', (string) @file_get_contents($registro)));
}

function testarBlocosSemOAlicerce(Navegador $navegador, string $site): void
{
    $exemplo = str_contains($navegador->site(), 'class="cms-banner"');
    confere('cms(\'banner\') mostra o exemplo de cms/exemplos/', $exemplo);
    mkdir("$site/inc/painel/blocos", 0755, true);
    file_put_contents("$site/inc/painel/blocos/banner.php", '<p>BANNER DO SITE: <?= count($itens) ?></p>');
    $doSite = $navegador->site();
    confere('o do site, em inc/painel/blocos/, vale no lugar', (bool) preg_match('/BANNER DO SITE: [1-9]/', $doSite));
    confere('e os outros blocos continuam os exemplos', str_contains($doSite, 'class="cms-contato'));
    unlink("$site/inc/painel/blocos/banner.php");
    rmdir("$site/inc/painel/blocos");
}
