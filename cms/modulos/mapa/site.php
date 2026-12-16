<?php

use Cms\Idiomas;

use function Cms\e;

/** @var list<array<string, mixed>> $itens */
$mapa = $itens[0];
?>
<section class="cms-mapa">
    <p><a href="https://www.google.com/maps/search/?api=1&amp;query=<?= e(rawurlencode((string) $mapa['busca'])) ?>"><?= e(Idiomas::escolher(['pt-br' => 'Ver no Google Maps', 'en' => 'View on Google Maps', 'es' => 'Ver en Google Maps'])) ?></a>: <?= e($mapa['busca']) ?></p>
<?php if ($mapa['texto'] !== '') { ?>
    <p><?= nl2br(e($mapa['texto'])) ?></p>
<?php } ?>
</section>
