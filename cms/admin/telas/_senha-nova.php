<?php

/** Os dois campos para escolher uma senha. */

use Cms\Usuarios;

use function Cms\campoSimples;
use function Cms\t;

?>
<?= campoSimples(t('campo.senha_nova'), [
    'type' => 'password',
    'name' => 'senha',
    'autocomplete' => 'new-password',
    'minlength' => Usuarios::SENHA_MINIMA,
    'required' => true,
]) ?>
<?= campoSimples(t('campo.senha_repetir'), [
    'type' => 'password',
    'name' => 'repetir',
    'autocomplete' => 'new-password',
    'required' => true,
]) ?>
