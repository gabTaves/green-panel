<?php

use Cms\Sessao;

use function Cms\e;
use function Cms\post;
use function Cms\t;

?>
<p><?= e(t('texto.esqueci')) ?></p>
<form method="post" action="?p=esqueci">
    <input type="hidden" name="token" value="<?= e(Sessao::token()) ?>">
    <label><?= e(t('campo.email')) ?> <input type="email" name="email" value="<?= e(post('email')) ?>" autocomplete="username" required></label>
    <button name="acao" value="esqueci"><?= e(t('botao.enviar_link')) ?></button>
</form>
<p><a href="?p=login"><?= e(t('link.voltar')) ?></a></p>
