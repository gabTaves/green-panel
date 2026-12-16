<?php

use Cms\Datas;
use Cms\Idiomas;

use function Cms\e;

/** @var list<array<string, mixed>> $itens */
$saibaMais = Idiomas::escolher(['pt-br' => 'Saiba mais', 'en' => 'Learn more', 'es' => 'Más información']);
?>
<ul class="cms-agenda">
<?php foreach ($itens as $item) { ?>
    <li>
    <?php if ($item['imagem']) { ?>
        <img src="<?= e($item['imagem']['src']) ?>"<?= $item['imagem']['srcset'] ? ' srcset="' . e($item['imagem']['srcset']) . '" sizes="(max-width: 767px) 100vw, 33vw"' : '' ?> width="<?= $item['imagem']['largura'] ?>" height="<?= $item['imagem']['altura'] ?>" alt="" loading="lazy">
    <?php } ?>
        <p><time datetime="<?= e($item['data'] . ($item['hora'] ? "T{$item['hora']}" : '')) ?>"><?= e(implode(', ', array_filter([Datas::periodo((string) $item['data'], (string) $item['data_fim']), Datas::hora($item['hora'])]))) ?></time></p>
        <h3><?= e($item['titulo']) ?></h3>
    <?php if ($item['local'] !== '') { ?>
        <p><?= e($item['local']) ?></p>
    <?php } ?>
    <?php if ($item['texto'] !== '') { ?>
        <p><?= nl2br(e($item['texto'])) ?></p>
    <?php } ?>
    <?php if ($item['link'] !== '') { ?>
        <a href="<?= e($item['link']) ?>"><?= e($item['botao'] !== '' ? $item['botao'] : $saibaMais) ?></a>
    <?php } ?>
    </li>
<?php } ?>
</ul>
