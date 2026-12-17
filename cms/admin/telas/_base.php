<?php

/**
 * A moldura de todas as telas: cabeçalho do HTML, menu lateral e avisos.
 *
 * @var string $titulo
 * @var string $tela
 * @var string $conteudo HTML da tela
 * @var array{string, bool}|null $aviso mensagem e se deu certo
 * @var array<string, mixed>|null $usuario null antes de entrar
 * @var list<array{endereco: string, rotulo: string, icone: string, atual: bool}> $menu
 */

use Cms\Config;
use Cms\Manutencao;

use function Cms\atributos;
use function Cms\camposEscondidos;
use function Cms\e;
use function Cms\icone;
use function Cms\parte;
use function Cms\t;

[$mensagem, $deuCerto] = $aviso ?? ['', true];
$versao = '?v=' . Config::VERSAO; // atualizou o painel, o navegador baixa de novo
$paginaAtual = static fn (bool $atual): ?string => $atual ? 'page' : null;
?>
<!DOCTYPE html>
<html lang="<?= e(Config::painel('idioma_painel', 'pt-br')) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="light dark">
    <title><?= e($titulo) ?> | <?= e(Config::painel('nome', 'Green Panel')) ?></title>
    <link rel="icon" href="<?= e(Config::painel('favicon', 'assets/marca/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="painel.css<?= e($versao) ?>">
    <script type="module" src="js/painel.js<?= e($versao) ?>"></script>
</head>
<body class="<?= $usuario ? 'dentro' : 'fora' ?>">
<?php if ($usuario): ?>
    <header class="lateral">
        <?= parte('_marca') ?>
        <nav aria-label="<?= e(t('menu.rotulo')) ?>">
        <?php foreach ($menu as $link): ?>
            <a <?= atributos(['href' => $link['endereco'], 'aria-current' => $paginaAtual($link['atual'])]) ?>>
                <?= icone($link['icone']) . e($link['rotulo']) ?>
            </a>
        <?php endforeach; ?>
        </nav>
        <div class="pessoa">
            <a <?= atributos(['href' => '?p=conta', 'aria-current' => $paginaAtual($tela === 'conta')]) ?>>
                <?= e($usuario['nome']) ?>
                <small><?= e(t('papel.' . $usuario['papel'])) ?></small>
            </a>
            <form method="post">
                <?= camposEscondidos() ?>
                <button class="simples" name="acao" value="sair"><?= e(t('botao.sair')) ?></button>
            </form>
        </div>
    </header>
<?php endif; ?>
    <main>
    <?php if (!$usuario): ?>
        <?= parte('_marca') ?>
    <?php endif; ?>
    <?php if ($usuario && $tela !== 'no-ar' && Manutencao::ligada()): ?>
        <p class="aviso espera"><?= e(t('texto.aviso_manutencao')) ?></p>
    <?php endif; ?>
        <h1><?= e($titulo) ?></h1>
    <?php if ($mensagem !== ''): ?>
        <p <?= atributos([
            'class' => $deuCerto ? 'aviso' : 'aviso erro',
            'role' => $deuCerto ? 'status' : 'alert',
        ]) ?>><?= e($mensagem) ?></p>
    <?php endif; ?>
        <?= $conteudo ?>
    </main>
</body>
</html>
