<?php

/** Símbolo e nome do painel. A primeira palavra sai em destaque. */

use Cms\Config;

use function Cms\e;

[$destaque, $resto] = explode(' ', Config::painel('nome', 'Green Panel'), 2) + [1 => ''];
$logo = Config::painel('logo', '');
$logoEscuro = Config::painel('logo_escuro', '');
?>
<span class="marca">
<?php if ($logo): ?>
    <picture>
    <?php if ($logoEscuro): ?>
        <source srcset="<?= e($logoEscuro) ?>" media="(prefers-color-scheme: dark)">
    <?php endif; ?>
        <img src="<?= e($logo) ?>" alt="" width="40" height="40">
    </picture>
<?php endif; ?>
    <span><b><?= e($destaque) ?></b> <?= e($resto) ?></span>
</span>
