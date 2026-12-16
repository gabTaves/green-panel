<?php

use Cms\Sessao;
use Cms\Usuarios;

use function Cms\e;
use function Cms\post;

?>
<p>Crie o usuário administrador. O código está no arquivo <code>dados/<?= e($arquivo) ?></code>, nos arquivos do site.</p>
<form method="post" action="?p=primeiro-acesso">
    <input type="hidden" name="token" value="<?= e(Sessao::token()) ?>">
    <label>Código <input name="codigo" value="<?= e(post('codigo')) ?>" autocomplete="off" required></label>
    <label>Nome <input name="nome" value="<?= e(post('nome')) ?>" autocomplete="name" maxlength="100" required></label>
    <label>E-mail <input type="email" name="email" value="<?= e(post('email')) ?>" autocomplete="username" required></label>
    <label>Nova senha <input type="password" name="senha" autocomplete="new-password" minlength="<?= Usuarios::SENHA_MINIMA ?>" required></label>
    <label>Repita a senha <input type="password" name="repetir" autocomplete="new-password" required></label>
    <button name="acao" value="primeiro-acesso">Criar e entrar</button>
</form>
