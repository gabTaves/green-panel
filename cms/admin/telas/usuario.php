<?php

/**
 * Cadastro de quem entra no painel.
 *
 * @var array<string, mixed>|null $salvo null quando o usuário é novo
 * @var array<string, mixed> $valores nome, papel e ativo, como devem aparecer
 */

use Cms\Usuarios;

use function Cms\atributos;
use function Cms\camposEscondidos;
use function Cms\campoSimples;
use function Cms\e;
use function Cms\parte;
use function Cms\post;
use function Cms\t;

?>
<form method="post" action="?p=usuario">
    <?= camposEscondidos(['id' => $salvo['id'] ?? 0]) ?>
    <?= campoSimples(t('campo.nome'), [
        'name' => 'nome',
        'value' => $valores['nome'],
        'maxlength' => 100,
        'required' => true,
    ]) ?>
    <label>
        <?= e(t('campo.papel')) ?>
        <select name="papel">
        <?php foreach (Usuarios::PAPEIS as $papel): ?>
            <option <?= atributos([
                'value' => $papel,
                'selected' => $papel === $valores['papel'],
            ]) ?>><?= e(t("papel.$papel")) ?></option>
        <?php endforeach; ?>
        </select>
    </label>
<?php if ($salvo): ?>
    <p><?= e(t('campo.email')) ?>: <?= e($salvo['email']) ?></p>
    <label>
        <input <?= atributos([
            'type' => 'checkbox',
            'name' => 'ativo',
            'value' => '1',
            'checked' => (bool) $valores['ativo'],
        ]) ?>>
        <?= e(t('campo.pode_entrar')) ?>
    </label>
<?php else: ?>
    <?= campoSimples(t('campo.email'), [
        'type' => 'email',
        'name' => 'email',
        'value' => post('email'),
        'autocomplete' => 'off',
        'required' => true,
    ]) ?>
    <?= parte('_senha-nova') ?>
<?php endif; ?>
    <button name="acao" value="salvar-usuario"><?= e(t('botao.salvar')) ?></button>
    <a href="?p=usuarios"><?= e(t('botao.cancelar')) ?></a>
</form>
