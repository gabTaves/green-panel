<?php

/** @var string $arquivoCodigo onde está o código que prova o acesso aos arquivos do site */

use function Cms\camposEscondidos;
use function Cms\campoSimples;
use function Cms\e;
use function Cms\parte;
use function Cms\post;
use function Cms\t;

?>
<p><?= e(t('texto.primeiro_acesso', $arquivoCodigo)) ?></p>
<form method="post" action="?p=primeiro-acesso">
    <?= camposEscondidos() ?>
    <?= campoSimples(t('campo.codigo'), [
        'name' => 'codigo',
        'value' => post('codigo'),
        'autocomplete' => 'off',
        'required' => true,
    ]) ?>
    <?= campoSimples(t('campo.nome'), [
        'name' => 'nome',
        'value' => post('nome'),
        'autocomplete' => 'name',
        'maxlength' => 100,
        'required' => true,
    ]) ?>
    <?= campoSimples(t('campo.email'), [
        'type' => 'email',
        'name' => 'email',
        'value' => post('email'),
        'autocomplete' => 'username',
        'required' => true,
    ]) ?>
    <?= parte('_senha-nova') ?>
    <button name="acao" value="primeiro-acesso"><?= e(t('botao.criar_entrar')) ?></button>
</form>
