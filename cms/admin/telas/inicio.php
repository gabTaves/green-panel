<?php

use Cms\Itens;
use Cms\Modulos;

use function Cms\e;
use function Cms\t;

/** @var array $modulos */
$icones = require __DIR__ . '/_icones.php';
?>
<p class="dica"><?= e(t('texto.inicio')) ?></p>
<ul class="cartoes">
<?php foreach ($modulos as $slug => $modulo) {
    $itens = Itens::noPainel($modulo['tabela'], 'ordem');
    $noAr = count(array_filter($itens, static fn (array $item): bool => (bool) $item['publicado']));
    $pendentes = count(array_filter($itens, static fn (array $item): bool => $item['pendente']));
    $foto = $modulo['foto'] && $itens ? Modulos::fotoDoItem($modulo, $itens[0]) : null; ?>
    <li>
        <a href="?p=modulo&amp;m=<?= e($slug) ?>">
            <span class="foto"><?php if ($foto) { ?><img src="<?= e($foto['src']) ?>" srcset="<?= e($foto['srcset']) ?>" sizes="420px" alt=""><?php } else { ?><svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= e($icones[$modulo['icone']] ?? $icones['texto']) ?>"/></svg><?php } ?></span>
            <span class="nome"><?= e($modulo['nome']) ?></span>
            <span class="dica"><?= e($modulo['unico'] ? t($noAr ? 'situacao.no_ar' : 'texto.falta_preencher') : t('texto.publicados', $noAr)) ?></span>
        <?php if ($pendentes) { ?>
            <span class="selo pendente"><?= e(t('texto.pendentes', $pendentes)) ?></span>
        <?php } ?>
        </a>
    </li>
<?php } ?>
</ul>
