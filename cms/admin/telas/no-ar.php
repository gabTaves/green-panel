<?php

/**
 * Põe o site no ar ou em manutenção. Só o administrador abre.
 *
 * @var bool $temPagina se existe a página que os visitantes veem na manutenção
 * @var bool $emManutencao
 */

use function Cms\atributos;
use function Cms\camposEscondidos;
use function Cms\e;
use function Cms\t;

$situacao = $emManutencao ? 'manutencao' : 'no_ar';
$acao = $emManutencao ? 'por-no-ar' : 'por-em-manutencao';
?>
<p><span class="selo <?= $emManutencao ? 'pendente' : 'no-ar' ?>"><?= e(t("texto.site_$situacao")) ?></span></p>
<p class="dica"><?= e(t("texto.site_{$situacao}_explica")) ?></p>
<p><a href="../../" target="_blank"><?= e(t('link.ver_site')) ?></a></p>
<?php if ($emManutencao || $temPagina): ?>
<form method="post" action="?p=no-ar">
    <?= camposEscondidos() ?>
    <button <?= atributos([
        'class' => $emManutencao ? null : 'simples',
        'name' => 'acao',
        'value' => $acao,
    ]) ?>><?= e(t("botao.$acao")) ?></button>
</form>
<?php else: ?>
<p class="dica"><?= e(t('erro.sem_pagina_manutencao')) ?></p>
<?php endif; ?>
