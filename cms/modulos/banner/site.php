<?php

use Cms\Idiomas;

use function Cms\e;

/** @var list<array<string, mixed>> $itens */
$saibaMais = Idiomas::escolher(['pt-br' => 'Saiba mais', 'en' => 'Learn more', 'es' => 'Más información']);
?>
<section class="cms-banner" aria-label="Destaques">
<?php foreach ($itens as $i => $item) {
    $link = (string) $item['link'];
    $soImagem = $item['titulo'] . $item['texto'] . $item['botao'] === ''; ?>
    <div class="cms-banner-item<?= $soImagem ? ' so-imagem' : '' ?>">
    <?php if ($item['imagem']) { ?>
        <?= $soImagem && $link !== '' ? '<a href="' . e($link) . '"' . ($item['alt'] === '' ? ' aria-label="' . e($saibaMais) . '"' : '') . '>' : '' ?>
<?php if ($item['imagem_celular']) {
            $celular = $item['imagem_celular']; ?>
<picture><source media="(max-width: 767px)" srcset="<?= e($celular['srcset'] ? $celular['srcset'] . ", {$celular['src']} {$celular['largura']}w" : $celular['src']) ?>" sizes="100vw" width="<?= $celular['largura'] ?>" height="<?= $celular['altura'] ?>"><?php } ?>
<img src="<?= e($item['imagem']['src']) ?>"<?= $item['imagem']['srcset'] ? ' srcset="' . e($item['imagem']['srcset']) . '" sizes="100vw"' : '' ?> width="<?= $item['imagem']['largura'] ?>" height="<?= $item['imagem']['altura'] ?>" alt="<?= e($item['alt']) ?>"<?= $i ? ' loading="lazy"' : '' ?>><?= $item['imagem_celular'] ? '</picture>' : '' ?><?= $soImagem && $link !== '' ? '</a>' : '' ?>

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
            <a href="<?= e($link) ?>"><?= e($item['botao'] !== '' ? $item['botao'] : $saibaMais) ?></a>
        <?php } ?>
        </div>
    <?php } ?>
    </div>
<?php } ?>
</section>
