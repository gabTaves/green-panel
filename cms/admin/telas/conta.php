<?php

use Cms\Sessao;
use Cms\Usuarios;

use function Cms\e;
use function Cms\t;

?>
<p><?= e($usuario['email']) ?>, <?= e(t('papel.' . $usuario['papel'])) ?></p>
<h2><?= e(t('titulo.trocar_senha')) ?></h2>
<form method="post" action="?p=conta">
    <input type="hidden" name="token" value="<?= e(Sessao::token()) ?>">
    <label><?= e(t('campo.senha_atual')) ?> <input type="password" name="atual" autocomplete="current-password" required></label>
    <label><?= e(t('campo.senha_nova')) ?> <input type="password" name="senha" autocomplete="new-password" minlength="<?= Usuarios::SENHA_MINIMA ?>" required></label>
    <label><?= e(t('campo.senha_repetir')) ?> <input type="password" name="repetir" autocomplete="new-password" required></label>
    <button name="acao" value="trocar-senha"><?= e(t('botao.trocar_senha')) ?></button>
</form>
