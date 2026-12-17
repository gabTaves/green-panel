<?php

/**
 * Põe o site no ar ou em manutenção. Só o administrador abre.
 *
 * @var bool $temPagina se existe a página que os visitantes veem na manutenção
 * @var bool $emManutencao
 * @var string $linkDaEquipe endereço completo, ou vazio quando não há link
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

<?php if ($emManutencao): ?>
<section class="link-da-equipe">
    <h2><?= e(t('titulo.link_equipe')) ?></h2>
    <p class="dica"><?= e(t('texto.link_equipe_explica')) ?></p>
    <form method="post" action="?p=no-ar">
        <?= camposEscondidos() ?>
    <?php if ($linkDaEquipe !== ''): ?>
        <p class="copiar">
            <input <?= atributos([
                'type' => 'text',
                'value' => $linkDaEquipe,
                'readonly' => true,
                'aria-label' => t('titulo.link_equipe'),
                'data-copiar' => true,
            ]) ?>>
        </p>
        <button class="simples" name="acao" value="apagar-link-equipe"><?= e(t('botao.apagar_link_equipe')) ?></button>
    <?php else: ?>
        <button name="acao" value="criar-link-equipe"><?= e(t('botao.criar_link_equipe')) ?></button>
    <?php endif; ?>
    </form>
</section>
<?php endif; ?>
