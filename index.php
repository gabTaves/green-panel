<?php

/** Página de exemplo, para ver os blocos e a prévia. No site de verdade, ela não vai. */

require __DIR__ . '/cms/site.php';
?>
<!DOCTYPE html>
<html lang="<?= Cms\e(Cms\Idiomas::atual()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Site de exemplo</title>
    <link rel="stylesheet" href="exemplo.css">
</head>
<body>
    <header><strong>Site de exemplo</strong></header>
    <?= cms('banner') ?>

    <main>
        <h1>Esta página mostra os blocos do painel</h1>
        <p>Os blocos vêm do painel. Só aparece o que foi publicado.</p>
        <p><a href="cms/admin/">Abrir o painel</a></p>
        <?= cms('galeria') ?>

        <?= cms('agenda') ?>

        <?= cms('contato') ?>

        <?= cms('mapa') ?>

    </main>
    <?= cms('popup') ?>

</body>
</html>
