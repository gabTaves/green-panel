<?php

/**
 * O e-mail que o site usa para enviar, guardado no mail/.env. Só o administrador abre.
 *
 * @var array<string, string> $valores como estão guardados ou, depois de um erro, como foram digitados
 * @var bool $temSenha se já há uma senha guardada. Ela nunca aparece na tela
 */

use function Cms\atributos;
use function Cms\camposEscondidos;
use function Cms\campoSimples;
use function Cms\e;
use function Cms\t;

$campo = static fn (string $nome, array $atributos = []): string => campoSimples(t("campo.$nome"), $atributos + [
    'name' => $nome,
    'value' => $valores[$nome] ?? null, // a senha não vem
    'maxlength' => 190,
    'autocomplete' => 'off',
    'required' => true,
]);
$seguranca = ['tls' => t('texto.smtp_tls'), 'ssl' => t('texto.smtp_ssl')];
?>
<p class="dica"><?= e(t('texto.email')) ?></p>
<form method="post" action="?p=email">
    <?= camposEscondidos() ?>
    <?= $campo('SMTP_HOST') ?>
    <label>
        <?= e(t('campo.SMTP_SECURE')) ?>
        <select name="SMTP_SECURE">
        <?php foreach ($seguranca as $valor => $rotulo): ?>
            <option <?= atributos([
                'value' => $valor,
                'selected' => $valor === $valores['SMTP_SECURE'],
            ]) ?>><?= e($rotulo) ?></option>
        <?php endforeach; ?>
        </select>
    </label>
    <?= $campo('SMTP_PORT', ['type' => 'number', 'min' => 1, 'max' => 65535, 'maxlength' => null]) ?>
    <?= $campo('SMTP_USER') ?>
    <?= $campo('SMTP_PASS', [
        'type' => 'password',
        'maxlength' => null,
        'autocomplete' => 'new-password',
        'required' => !$temSenha,
    ]) ?>
<?php if ($temSenha): ?>
    <p class="ajuda"><?= e(t('texto.senha_guardada')) ?></p>
<?php endif; ?>
    <?= $campo('MAIL_FROM', ['type' => 'email']) ?>
    <?= $campo('MAIL_FROM_NAME', ['required' => false]) ?>
    <?= $campo('MAIL_TO', ['maxlength' => 500]) ?>
    <?= $campo('CMS_URL', ['type' => 'url', 'required' => false]) ?>
    <button name="acao" value="salvar-email"><?= e(t('botao.salvar')) ?></button>
</form>
<?php if ($temSenha): ?>
<h2 class="secao"><?= e(t('titulo.testar_email')) ?></h2>
<p class="dica"><?= e(t('texto.testar_email')) ?></p>
<form method="post" action="?p=email">
    <?= camposEscondidos() ?>
    <button class="simples" name="acao" value="testar-email"><?= e(t('botao.testar_email')) ?></button>
</form>
<?php endif; ?>
