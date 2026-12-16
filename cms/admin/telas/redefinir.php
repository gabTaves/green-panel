<?php

use Cms\Sessao;
use Cms\Usuarios;

use function Cms\e;
use function Cms\t;

?>
<?php if ($valido) { ?>
<form method="post" action="?p=redefinir">
    <input type="hidden" name="token" value="<?= e(Sessao::token()) ?>">
    <input type="hidden" name="codigo" value="<?= e($codigo) ?>">
    <label><?= e(t('campo.senha_nova')) ?> <input type="password" name="senha" autocomplete="new-password" minlength="<?= Usuarios::SENHA_MINIMA ?>" required></label>
    <label><?= e(t('campo.senha_repetir')) ?> <input type="password" name="repetir" autocomplete="new-password" required></label>
    <button name="acao" value="redefinir"><?= e(t('botao.salvar_senha')) ?></button>
</form>
<?php } else { ?>
<p><?= e(t('texto.link_vencido')) ?></p>
<p><a href="?p=esqueci"><?= e(t('link.outro')) ?></a></p>
<?php } ?>
