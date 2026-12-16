<?php

use Cms\Idiomas;

use function Cms\e;
use function Cms\t;

/**
 * Uma foto do campo de várias fotos.
 *
 * @var string $nome campo
 * @var string $chave posição no formulário
 * @var array $foto
 */
$campoFoto = "f[$nome][$chave]";
$idiomas = Idiomas::lista();
?>
<li>
    <img<?= isset($foto['src']) ? ' src="' . e($foto['src']) . '"' : '' ?><?= !empty($foto['srcset']) ? ' srcset="' . e($foto['srcset']) . '" sizes="180px"' : '' ?> alt="" loading="lazy">
    <input type="hidden" name="<?= e($campoFoto) ?>[id]" value="<?= (int) ($foto['id'] ?? 0) ?>">
<?php foreach (array_intersect_key(Idiomas::abrir($foto['legenda'] ?? ''), $idiomas) as $codigo => $texto) { ?>
    <input data-em="<?= e($codigo) ?>" lang="<?= e($codigo) ?>" name="<?= e($campoFoto) ?>[legenda][<?= e($codigo) ?>]" value="<?= e($texto) ?>" maxlength="160" placeholder="<?= e(t('campo.legenda')) ?>" aria-label="<?= e(t('campo.legenda') . (count($idiomas) > 1 ? ', ' . $idiomas[$codigo] : '')) ?>">
<?php } ?>
    <noscript><label><input type="checkbox" name="<?= e($campoFoto) ?>[tirar]" value="1"><?= e(t('botao.tirar_foto')) ?></label></noscript>
    <span class="foto-acoes" hidden>
        <button type="button" class="simples" data-mover="-1" aria-label="<?= e(t('botao.foto_antes')) ?>">←</button>
        <button type="button" class="simples" data-mover="1" aria-label="<?= e(t('botao.foto_depois')) ?>">→</button>
        <button type="button" class="texto" data-fora aria-label="<?= e(t('botao.tirar_foto')) ?>"><?= e(t('botao.tirar')) ?></button>
    </span>
</li>
