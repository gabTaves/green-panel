<?php

use Cms\Config;
use Cms\Sessao;

use function Cms\e;
use function Cms\t;

/** @var string $titulo @var string $tela @var string $conteudo @var array|null $aviso @var array|null $usuario */
$nome = Config::painel('nome', 'Green Panel');
$menu = ['inicio', 'imagens', ...(Sessao::administrador() ? ['usuarios', 'registro'] : [])];
?>
<!DOCTYPE html>
<html lang="<?= e(Config::painel('idioma_painel', 'pt-br')) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="light dark">
    <title><?= e($titulo) ?> | <?= e($nome) ?></title>
    <link rel="icon" href="<?= e(Config::painel('favicon', 'assets/marca/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="painel.css">
</head>
<body>
<?php if ($usuario) { ?>
    <header>
        <?php require __DIR__ . '/_marca.php'; ?>
        <nav aria-label="<?= e(t('menu.rotulo')) ?>">
        <?php foreach ($menu as $item) { ?>
            <a href="?p=<?= e($item) ?>"<?= $item === $tela ? ' aria-current="page"' : '' ?>><?= e(t("titulo.$item")) ?></a>
        <?php } ?>
            <a href="?p=conta"<?= $tela === 'conta' ? ' aria-current="page"' : '' ?>><?= e($usuario['nome']) ?></a>
        </nav>
        <form method="post">
            <input type="hidden" name="token" value="<?= e(Sessao::token()) ?>">
            <button class="simples" name="acao" value="sair"><?= e(t('botao.sair')) ?></button>
        </form>
    </header>
<?php } ?>
    <main<?= $usuario ? '' : ' class="estreita"' ?>>
    <?php if (!$usuario) {
        require __DIR__ . '/_marca.php';
    } ?>
        <h1><?= e($titulo) ?></h1>
    <?php if ($aviso) { ?>
        <p class="aviso<?= $aviso[1] ? '' : ' erro' ?>" role="<?= $aviso[1] ? 'status' : 'alert' ?>"><?= e($aviso[0]) ?></p>
    <?php } ?>
        <?= $conteudo ?>
    </main>
</body>
</html>
