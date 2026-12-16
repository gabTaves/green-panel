<?php

/** @var array<string, mixed> $usuario */

use function Cms\camposEscondidos;
use function Cms\campoSimples;
use function Cms\e;
use function Cms\parte;
use function Cms\t;

?>
<p><?= e($usuario['email']) ?>, <?= e(t('papel.' . $usuario['papel'])) ?></p>

<h2><?= e(t('titulo.trocar_senha')) ?></h2>
<form method="post" action="?p=conta">
    <?= camposEscondidos() ?>
    <?= campoSimples(t('campo.senha_atual'), [
        'type' => 'password',
        'name' => 'atual',
        'autocomplete' => 'current-password',
        'required' => true,
    ]) ?>
    <?= parte('_senha-nova') ?>
    <button name="acao" value="trocar-senha"><?= e(t('botao.trocar_senha')) ?></button>
</form>
