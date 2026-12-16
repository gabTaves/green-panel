<?php

use Cms\Config;
use Cms\Modulos;
use Cms\Sessao;

use function Cms\e;
use function Cms\t;

/** @var string $titulo @var string $tela @var string $conteudo @var array|null $aviso @var array|null $usuario */
$nome = Config::painel('nome', 'Green Panel');
$icones = [
    'inicio' => 'M3 11l9-8 9 8v10h-6v-6H9v6H3z',
    'imagem' => 'M3 5h18v14H3zM3 16l5-5 5 5 3-3 5 4',
    'imagens' => 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z',
    'texto' => 'M5 6h14M5 11h14M5 16h9',
    'agenda' => 'M4 6h16v14H4zM4 10h16M8 3v4M16 3v4',
    'usuarios' => 'M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7zM3 20c0-4 3-6 6-6s6 2 6 6M16 4.5a3.5 3.5 0 0 1 0 6.5M18 14.5c2 .8 3 2.7 3 5.5',
    'registro' => 'M12 21a9 9 0 1 0-9-9M3 5v7h7M12 7v5l3 2',
    'conta' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21c0-4.5 3.5-7 8-7s8 2.5 8 7',
];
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
