<?php

/**
 * Os códigos do Google e do Pixel da Meta e os trechos de código do site. Só o administrador abre.
 *
 * @var array<string, string> $valores como estão guardados ou, depois de um erro, como foram digitados
 */

use function Cms\atributos;
use function Cms\camposEscondidos;
use function Cms\e;
use function Cms\t;

$codigos = ['google', 'pixel', 'verificacao'];
$trechos = ['trecho_head', 'trecho_fim'];
?>
<p class="dica"><?= e(t('texto.integracoes')) ?></p>
<form method="post" action="?p=integracoes" class="integracoes">
    <?= camposEscondidos() ?>
<?php foreach ($codigos as $nome): ?>
    <div class="campo">
        <label>
            <?= e(t("campo.$nome")) ?>
            <input <?= atributos([
                'name' => $nome,
                'value' => $valores[$nome],
                'maxlength' => $nome === 'verificacao' ? 300 : 30,
                'autocomplete' => 'off',
                'spellcheck' => 'false',
                'aria-describedby' => "ajuda-$nome",
            ]) ?>>
        </label>
        <p class="ajuda" id="ajuda-<?= e($nome) ?>"><?= e(t("ajuda.$nome")) ?></p>
    </div>
<?php endforeach; ?>

    <h2 class="secao"><?= e(t('titulo.trechos')) ?></h2>
    <p class="dica"><?= e(t('texto.trechos')) ?></p>
<?php foreach ($trechos as $nome): ?>
    <div class="campo">
        <label>
            <?= e(t("campo.$nome")) ?>
            <textarea <?= atributos([
                'name' => $nome,
                'rows' => 6,
                'maxlength' => 20000,
                'spellcheck' => 'false',
                'class' => 'codigo',
                'aria-describedby' => "ajuda-$nome",
            ]) ?>><?= e($valores[$nome]) ?></textarea>
        </label>
        <p class="ajuda" id="ajuda-<?= e($nome) ?>"><?= e(t("ajuda.$nome")) ?></p>
    </div>
<?php endforeach; ?>
    <button name="acao" value="salvar-integracoes"><?= e(t('botao.salvar')) ?></button>
</form>
