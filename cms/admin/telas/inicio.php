<?php

use Cms\Itens;
use Cms\Site;

use function Cms\e;
use function Cms\t;

/** @var array $modulos */
?>
<p class="dica"><?= e(t('texto.inicio')) ?></p>
<ul class="cartoes">
<?php foreach ($modulos as $slug => $modulo) {
    $itens = Itens::noPainel($modulo['tabela'], 'ordem');
    $noAr = count(array_filter($itens, static fn (array $item): bool => (bool) $item['publicado']));
    $pendentes = count(array_filter($itens, static fn (array $item): bool => $item['pendente']));
    $foto = $modulo['foto'] && $itens ? Site::imagem((int) $itens[0][$modulo['foto']]) : null; ?>
    <li>
        <a href="?p=modulo&amp;m=<?= e($slug) ?>">
            <span class="foto"><?php if ($foto) { ?><img src="<?= e($foto['src']) ?>" srcset="<?= e($foto['srcset']) ?>" sizes="420px" alt=""><?php } ?></span>
            <span class="nome"><?= e($modulo['nome']) ?></span>
            <span class="dica"><?= e(t('texto.publicados', $noAr)) ?></span>
        <?php if ($pendentes) { ?>
            <span class="selo pendente"><?= e(t('texto.pendentes', $pendentes)) ?></span>
        <?php } ?>
        </a>
    </li>
<?php } ?>
</ul>
