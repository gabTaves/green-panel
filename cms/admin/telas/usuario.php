<?php

use Cms\Sessao;
use Cms\Usuarios;

use function Cms\e;
use function Cms\post;

?>
<?php
$enviado = isset($_POST['nome']);
$papel = $enviado ? post('papel') : ($item['papel'] ?? 'editor');
$ativo = $enviado ? post('ativo') === '1' : (bool) ($item['ativo'] ?? true);
?>
<form method="post" action="?p=usuario">
    <input type="hidden" name="token" value="<?= e(Sessao::token()) ?>">
    <input type="hidden" name="id" value="<?= (int) ($item['id'] ?? 0) ?>">
    <label>Nome <input name="nome" value="<?= e($enviado ? post('nome') : ($item['nome'] ?? '')) ?>" maxlength="100" required></label>
    <label>Papel
        <select name="papel">
        <?php foreach (Usuarios::PAPEIS as $valor => $rotulo) { ?>
            <option value="<?= e($valor) ?>"<?= $valor === $papel ? ' selected' : '' ?>><?= e($rotulo) ?></option>
        <?php } ?>
        </select>
    </label>
<?php if ($item) { ?>
    <p>E-mail: <?= e($item['email']) ?></p>
    <label><input type="checkbox" name="ativo" value="1"<?= $ativo ? ' checked' : '' ?>>Pode entrar no painel</label>
<?php } else { ?>
    <label>E-mail <input type="email" name="email" value="<?= e(post('email')) ?>" autocomplete="off" required></label>
    <label>Nova senha <input type="password" name="senha" autocomplete="new-password" minlength="<?= Usuarios::SENHA_MINIMA ?>" required></label>
    <label>Repita a senha <input type="password" name="repetir" autocomplete="new-password" required></label>
<?php } ?>
    <button name="acao" value="salvar-usuario">Salvar</button>
    <a href="?p=usuarios">Cancelar</a>
</form>
