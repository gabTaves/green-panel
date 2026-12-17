<?php

use function Cms\camposEscondidos;
use function Cms\campoSimples;
use function Cms\e;
use function Cms\post;
use function Cms\t;

?>
<form method="post" action="?p=login">
    <?= camposEscondidos() ?>
    <?= campoSimples(t('campo.email'), [
        'type' => 'email',
        'name' => 'email',
        'value' => post('email'),
        'autocomplete' => 'username',
        'required' => true,
    ]) ?>
    <?= campoSimples(t('campo.senha'), [
        'type' => 'password',
        'name' => 'senha',
        'autocomplete' => 'current-password',
        'required' => true,
    ]) ?>
    <button name="acao" value="entrar"><?= e(t('botao.entrar')) ?></button>
</form>
<p><a href="?p=esqueci"><?= e(t('link.esqueci')) ?></a></p>
