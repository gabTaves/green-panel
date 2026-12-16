<?php

use Cms\Sessao;
use Cms\Usuarios;

use function Cms\e;
use function Cms\post;
use function Cms\t;

?>
<?php
$enviado = isset($_POST['nome']);
$papel = $enviado ? post('papel') : ($item['papel'] ?? 'editor');
$ativo = $enviado ? post('ativo') === '1' : (bool) ($item['ativo'] ?? true);
?>
<form method="post" action="?p=usuario">
    <input type="hidden" name="token" value="<?= e(Sessao::token()) ?>">
    <input type="hidden" name="id" value="<?= (int) ($item['id'] ?? 0) ?>">
    <label><?= e(t('campo.nome')) ?> <input name="nome" value="<?= e($enviado ? post('nome') : ($item['nome'] ?? '')) ?>" maxlength="100" required></label>
    <label><?= e(t('campo.papel')) ?>
        <select name="papel">
        <?php foreach (Usuarios::PAPEIS as $valor) { ?>
            <option value="<?= e($valor) ?>"<?= $valor === $papel ? ' selected' : '' ?>><?= e(t("papel.$valor")) ?></option>
        <?php } ?>
        </select>
    </label>
<?php if ($item) { ?>
    <p><?= e(t('campo.email')) ?>: <?= e($item['email']) ?></p>
    <label><input type="checkbox" name="ativo" value="1"<?= $ativo ? ' checked' : '' ?>><?= e(t('campo.pode_entrar')) ?></label>
<?php } else { ?>
    <label><?= e(t('campo.email')) ?> <input type="email" name="email" value="<?= e(post('email')) ?>" autocomplete="off" required></label>
    <label><?= e(t('campo.senha_nova')) ?> <input type="password" name="senha" autocomplete="new-password" minlength="<?= Usuarios::SENHA_MINIMA ?>" required></label>
    <label><?= e(t('campo.senha_repetir')) ?> <input type="password" name="repetir" autocomplete="new-password" required></label>
<?php } ?>
    <button name="acao" value="salvar-usuario"><?= e(t('botao.salvar')) ?></button>
    <a href="?p=usuarios"><?= e(t('botao.cancelar')) ?></a>
</form>
