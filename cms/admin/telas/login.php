<?php

use Cms\Sessao;

use function Cms\e;
use function Cms\post;
use function Cms\t;

?>
<form method="post" action="?p=login">
    <input type="hidden" name="token" value="<?= e(Sessao::token()) ?>">
    <label><?= e(t('campo.email')) ?> <input type="email" name="email" value="<?= e(post('email')) ?>" autocomplete="username" required></label>
    <label><?= e(t('campo.senha')) ?> <input type="password" name="senha" autocomplete="current-password" required></label>
    <button name="acao" value="entrar"><?= e(t('botao.entrar')) ?></button>
</form>
<p><a href="?p=esqueci"><?= e(t('link.esqueci')) ?></a></p>
