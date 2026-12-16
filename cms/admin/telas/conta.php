<?php

use Cms\Sessao;
use Cms\Usuarios;

use function Cms\e;

?>
<p><?= e($usuario['email']) ?>, <?= e(Usuarios::PAPEIS[$usuario['papel']]) ?></p>
<h2>Trocar a senha</h2>
<form method="post" action="?p=conta">
    <input type="hidden" name="token" value="<?= e(Sessao::token()) ?>">
    <label>Senha atual <input type="password" name="atual" autocomplete="current-password" required></label>
    <label>Nova senha <input type="password" name="senha" autocomplete="new-password" minlength="<?= Usuarios::SENHA_MINIMA ?>" required></label>
    <label>Repita a senha <input type="password" name="repetir" autocomplete="new-password" required></label>
    <button name="acao" value="trocar-senha">Trocar a senha</button>
</form>
