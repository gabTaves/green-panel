<?php

use Cms\Config;
use Cms\Modulos;
use Cms\Sessao;

use function Cms\e;
use function Cms\t;

/** @var string $titulo @var string $tela @var string $conteudo @var array|null $aviso @var array|null $usuario */
$nome = Config::painel('nome', 'Green Panel');
$icones = require __DIR__ . '/_icones.php';
$menu = [];
if ($usuario) {
    $menu['?p=inicio'] = [t('titulo.inicio'), 'inicio', $tela === 'inicio'];
    foreach (Modulos::lista() as $slug => $m) {
        $menu['?p=modulo&m=' . rawurlencode($slug)] = [$m['nome'], $m['icone'], ($modulo['slug'] ?? '') === $slug];
    }
    foreach (['imagens', ...(Sessao::administrador() ? ['usuarios', 'registro'] : [])] as $item) {
        $menu["?p=$item"] = [t("titulo.$item"), $item, $item === $tela || ($item === 'usuarios' && $tela === 'usuario')];
    }
}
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
    <script src="painel.js" defer></script>
</head>
<body class="<?= $usuario ? 'dentro' : 'fora' ?>">
<?php if ($usuario) { ?>
    <header class="lateral">
        <?php require __DIR__ . '/_marca.php'; ?>
        <nav aria-label="<?= e(t('menu.rotulo')) ?>">
        <?php foreach ($menu as $endereco => [$rotulo, $icone, $atual]) { ?>
            <a href="<?= e($endereco) ?>"<?= $atual ? ' aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= e($icones[$icone] ?? $icones['texto']) ?>"/></svg><?= e($rotulo) ?></a>
        <?php } ?>
        </nav>
        <div class="pessoa">
            <a href="?p=conta"<?= $tela === 'conta' ? ' aria-current="page"' : '' ?>><?= e($usuario['nome']) ?><small><?= e(t('papel.' . $usuario['papel'])) ?></small></a>
            <form method="post">
                <input type="hidden" name="token" value="<?= e(Sessao::token()) ?>">
                <button class="simples" name="acao" value="sair"><?= e(t('botao.sair')) ?></button>
            </form>
        </div>
    </header>
<?php } ?>
    <main>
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
