<?php

use Cms\Idiomas;

use function Cms\e;

// Abre e fecha sem JavaScript. Lembrar de quem já fechou (campo "dias") fica por conta do site.

/** @var list<array<string, mixed>> $itens */
$popup = $itens[0];
$saibaMais = Idiomas::escolher(['pt-br' => 'Saiba mais', 'en' => 'Learn more', 'es' => 'Más información']);
$fechar = Idiomas::escolher(['pt-br' => 'Fechar', 'en' => 'Close', 'es' => 'Cerrar']);
$soImagem = $popup['imagem'] && $popup['titulo'] . $popup['texto'] . $popup['botao'] === '';
$abre = $soImagem && $popup['link'] !== '' ? '<a href="' . e($popup['link']) . '"' . ($popup['alt'] === '' ? ' aria-label="' . e($saibaMais) . '"' : '') . '>' : '';
?>
<dialog open class="cms-popup" aria-label="<?= e($popup['titulo'] ?: ($popup['alt'] ?: Idiomas::escolher(['pt-br' => 'Aviso', 'en' => 'Notice', 'es' => 'Aviso']))) ?>">
    <form method="dialog"><button aria-label="<?= e($fechar) ?>">×</button></form>
<?php if ($popup['imagem']) { ?>
    <?= $abre ?><img src="<?= e($popup['imagem']['src']) ?>"<?= $popup['imagem']['srcset'] ? ' srcset="' . e($popup['imagem']['srcset']) . '" sizes="(max-width: 560px) 90vw, 500px"' : '' ?> width="<?= $popup['imagem']['largura'] ?>" height="<?= $popup['imagem']['altura'] ?>" alt="<?= e($popup['alt']) ?>"><?= $abre ? '</a>' : '' ?>

<?php } ?>
<?php if ($popup['titulo'] !== '') { ?>
    <h2><?= e($popup['titulo']) ?></h2>
<?php } ?>
<?php if ($popup['texto'] !== '') { ?>
    <p><?= nl2br(e($popup['texto'])) ?></p>
<?php } ?>
<?php if ($popup['link'] !== '' && !$soImagem) { ?>
    <p><a href="<?= e($popup['link']) ?>"><?= e($popup['botao'] !== '' ? $popup['botao'] : $saibaMais) ?></a></p>
<?php } ?>
</dialog>
