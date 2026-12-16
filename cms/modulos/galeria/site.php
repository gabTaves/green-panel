<?php

use Cms\Idiomas;

use function Cms\e;

/** @var list<array<string, mixed>> $itens */
$ampliar = Idiomas::escolher(['pt-br' => 'Ampliar a foto', 'en' => 'Enlarge photo', 'es' => 'Ampliar la foto']);
?>
<?php foreach ($itens as $item) { ?>
<section class="cms-galeria">
<?php if ($item['titulo'] !== '') { ?>
    <h2><?= e($item['titulo']) ?></h2>
<?php } ?>
<?php if ($item['texto'] !== '') { ?>
    <p><?= nl2br(e($item['texto'])) ?></p>
<?php } ?>
    <ul>
    <?php foreach ($item['fotos'] as $i => $foto) { ?>
        <li>
            <a href="<?= e($foto['src']) ?>"<?= $foto['legenda'] === '' ? ' aria-label="' . e($ampliar . ' ' . ($i + 1)) . '"' : '' ?>>
                <img src="<?= e($foto['src']) ?>"<?= $foto['srcset'] ? ' srcset="' . e($foto['srcset']) . '" sizes="(max-width: 767px) 50vw, 25vw"' : '' ?> width="<?= $foto['largura'] ?>" height="<?= $foto['altura'] ?>" alt="" loading="lazy">
            <?php if ($foto['legenda'] !== '') { ?>
                <span><?= e($foto['legenda']) ?></span>
            <?php } ?>
            </a>
        </li>
    <?php } ?>
    </ul>
</section>
<?php } ?>
