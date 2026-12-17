<?php

/**
 * Os códigos do Google e do Pixel da Meta, guardados no mail/.env. Só o administrador abre.
 *
 * @var array<string, string> $valores como estão guardados ou, depois de um erro, como foram digitados
 */

use Cms\Integracoes;

use function Cms\atributos;
use function Cms\camposEscondidos;
use function Cms\e;
use function Cms\t;

?>
<p class="dica"><?= e(t('texto.integracoes')) ?></p>
<form method="post" action="?p=integracoes">
    <?= camposEscondidos() ?>
<?php foreach (Integracoes::CAMPOS as $nome): ?>
    <div class="campo">
        <label>
            <?= e(t("campo.$nome")) ?>
            <input <?= atributos([
                'name' => $nome,
                'value' => $valores[$nome] ?? '',
                'maxlength' => 300,
                'autocomplete' => 'off',
                'spellcheck' => 'false',
                'aria-describedby' => "ajuda-$nome",
            ]) ?>>
        </label>
        <p class="ajuda" id="ajuda-<?= e($nome) ?>"><?= e(t("ajuda.$nome")) ?></p>
    </div>
<?php endforeach; ?>
    <button name="acao" value="salvar-integracoes"><?= e(t('botao.salvar')) ?></button>
</form>
