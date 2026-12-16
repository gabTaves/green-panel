<?php

use Cms\Sessao;
use Cms\Usuarios;

use function Cms\e;
use function Cms\post;
use function Cms\t;

?>
<p><?= e(t('texto.primeiro_acesso', "dados/$arquivoCodigo")) ?></p>
<form method="post" action="?p=primeiro-acesso">
    <input type="hidden" name="token" value="<?= e(Sessao::token()) ?>">
    <label><?= e(t('campo.codigo')) ?> <input name="codigo" value="<?= e(post('codigo')) ?>" autocomplete="off" required></label>
    <label><?= e(t('campo.nome')) ?> <input name="nome" value="<?= e(post('nome')) ?>" autocomplete="name" maxlength="100" required></label>
    <label><?= e(t('campo.email')) ?> <input type="email" name="email" value="<?= e(post('email')) ?>" autocomplete="username" required></label>
    <label><?= e(t('campo.senha_nova')) ?> <input type="password" name="senha" autocomplete="new-password" minlength="<?= Usuarios::SENHA_MINIMA ?>" required></label>
    <label><?= e(t('campo.senha_repetir')) ?> <input type="password" name="repetir" autocomplete="new-password" required></label>
    <button name="acao" value="primeiro-acesso"><?= e(t('botao.criar_entrar')) ?></button>
</form>
