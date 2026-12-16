<?php

use Cms\Sessao;

use function Cms\e;
use function Cms\post;

?>
<p>Enviamos um link para você criar uma nova senha.</p>
<form method="post" action="?p=esqueci">
    <input type="hidden" name="token" value="<?= e(Sessao::token()) ?>">
    <label>E-mail <input type="email" name="email" value="<?= e(post('email')) ?>" autocomplete="username" required></label>
    <button name="acao" value="esqueci">Enviar link</button>
</form>
<p><a href="?p=login">Voltar</a></p>
