<?php

/**
 * O site ao lado do formulário, no tamanho de computador ou de celular.
 *
 * @var string $previa endereço da página
 */

use function Cms\e;
use function Cms\t;

?>
<section class="previa" aria-label="<?= e(t('texto.previa')) ?>">
    <div class="previa-topo">
        <strong><?= e(t('texto.previa')) ?></strong>
        <span class="dica"><?= e(t('texto.previa_dica')) ?></span>
        <div class="telas" role="group" aria-label="<?= e(t('texto.tamanho')) ?>">
            <button type="button" data-largura="1280" aria-pressed="true"><?= e(t('botao.computador')) ?></button>
            <button type="button" data-largura="390" aria-pressed="false"><?= e(t('botao.celular')) ?></button>
        </div>
    </div>
    <div class="moldura">
        <iframe src="<?= e($previa) ?>" title="<?= e(t('texto.previa')) ?>"></iframe>
    </div>
</section>
