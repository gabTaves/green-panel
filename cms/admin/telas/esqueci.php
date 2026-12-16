<?php

use function Cms\camposEscondidos;
use function Cms\campoSimples;
use function Cms\e;
use function Cms\post;
use function Cms\t;

?>
<p><?= e(t('texto.esqueci')) ?></p>
<form method="post" action="?p=esqueci">
    <?= camposEscondidos() ?>
    <?= campoSimples(t('campo.email'), [
        'type' => 'email',
        'name' => 'email',
        'value' => post('email'),
        'autocomplete' => 'username',
        'required' => true,
    ]) ?>
    <button name="acao" value="esqueci"><?= e(t('botao.enviar_link')) ?></button>
</form>
<p><a href="?p=login"><?= e(t('link.voltar')) ?></a></p>
