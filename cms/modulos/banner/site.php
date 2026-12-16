<?php

use function Cms\e;

/** @var list<array<string, mixed>> $itens */
?>
<section class="cms-banner" aria-label="Destaques">
<?php foreach ($itens as $i => $item) {
    $link = (string) $item['link'];
    $soImagem = $item['titulo'] . $item['texto'] . $item['botao'] === ''; ?>
    <div class="cms-banner-item<?= $soImagem ? ' so-imagem' : '' ?>">
    <?php if ($item['imagem']) { ?>
        <?= $soImagem && $link !== '' ? '<a href="' . e($link) . '"' . ($item['alt'] === '' ? ' aria-label="Saiba mais"' : '') . '>' : '' ?>
<img src="<?= e($item['imagem']['src']) ?>"<?= $item['imagem']['srcset'] ? ' srcset="' . e($item['imagem']['srcset']) . '" sizes="100vw"' : '' ?> width="<?= $item['imagem']['largura'] ?>" height="<?= $item['imagem']['altura'] ?>" alt="<?= e($item['alt']) ?>"<?= $i ? ' loading="lazy"' : '' ?>><?= $soImagem && $link !== '' ? '</a>' : '' ?>

    <?php } ?>
    <?php if (!$soImagem) { ?>
        <div class="cms-banner-texto">
        <?php if ($item['titulo'] !== '') { ?>
            <h2><?= e($item['titulo']) ?></h2>
        <?php } ?>
        <?php if ($item['texto'] !== '') { ?>
            <p><?= nl2br(e($item['texto'])) ?></p>
        <?php } ?>
        <?php if ($link !== '') { ?>
            <a href="<?= e($link) ?>"><?= e($item['botao'] !== '' ? $item['botao'] : 'Saiba mais') ?></a>
        <?php } ?>
        </div>
    <?php } ?>
    </div>
<?php } ?>
</section>
