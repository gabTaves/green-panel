<?php

use Cms\Sessao;
use Cms\Usuarios;

use function Cms\e;

?>
<?php if ($valido) { ?>
<form method="post" action="?p=redefinir">
    <input type="hidden" name="token" value="<?= e(Sessao::token()) ?>">
    <input type="hidden" name="codigo" value="<?= e($codigo) ?>">
    <label>Nova senha <input type="password" name="senha" autocomplete="new-password" minlength="<?= Usuarios::SENHA_MINIMA ?>" required></label>
    <label>Repita a senha <input type="password" name="repetir" autocomplete="new-password" required></label>
    <button name="acao" value="redefinir">Salvar a nova senha</button>
</form>
<?php } else { ?>
<p>Este link não vale mais. Cada link funciona uma única vez, por até 1 hora.</p>
<p><a href="?p=esqueci">Pedir outro link</a></p>
<?php } ?>
