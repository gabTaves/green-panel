<?php

use Cms\Sessao;

use function Cms\e;
use function Cms\post;

?>
<form method="post" action="?p=login">
    <input type="hidden" name="token" value="<?= e(Sessao::token()) ?>">
    <label>E-mail <input type="email" name="email" value="<?= e(post('email')) ?>" autocomplete="username" required></label>
    <label>Senha <input type="password" name="senha" autocomplete="current-password" required></label>
    <button name="acao" value="entrar">Entrar</button>
</form>
<p><a href="?p=esqueci">Esqueci a senha</a></p>
