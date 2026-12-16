<?php

use Cms\Config;

use function Cms\e;

// Símbolo e nome do painel. A primeira palavra sai em destaque.
[$destaque, $resto] = explode(' ', Config::painel('nome', 'Green Panel'), 2) + [1 => ''];
$logo = Config::painel('logo', '');
$escuro = Config::painel('logo_escuro', '');
?>
<span class="marca">
<?php if ($logo) { ?>
    <picture>
    <?php if ($escuro) { ?>
        <source srcset="<?= e($escuro) ?>" media="(prefers-color-scheme: dark)">
    <?php } ?>
        <img src="<?= e($logo) ?>" alt="" width="40" height="40">
    </picture>
<?php } ?>
    <span><b><?= e($destaque) ?></b> <?= e($resto) ?></span>
</span>
