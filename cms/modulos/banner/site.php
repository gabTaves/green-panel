<?php

use function Cms\e;

/** @var list<array<string, mixed>> $itens */
?>
<section class="cms-banner" aria-label="Destaques">
<?php foreach ($itens as $i => $item) { ?>
    <div class="cms-banner-item">
    <?php if ($item['imagem']) { ?>
        <img src="<?= e($item['imagem']['src']) ?>"<?= $item['imagem']['srcset'] ? ' srcset="' . e($item['imagem']['srcset']) . '" sizes="100vw"' : '' ?> width="<?= $item['imagem']['largura'] ?>" height="<?= $item['imagem']['altura'] ?>" alt="<?= e($item['alt']) ?>"<?= $i ? ' loading="lazy"' : '' ?>>
    <?php } ?>
        <div class="cms-banner-texto">
            <h2><?= e($item['titulo']) ?></h2>
        <?php if ($item['texto'] !== '') { ?>
            <p><?= nl2br(e($item['texto'])) ?></p>
        <?php } ?>
        <?php if ($item['link'] !== '' && $item['link'] !== null) { ?>
            <a href="<?= e($item['link']) ?>"><?= e($item['botao'] !== '' ? $item['botao'] : 'Saiba mais') ?></a>
        <?php } ?>
        </div>
    </div>
<?php } ?>
</section>
