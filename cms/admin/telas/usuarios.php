<?php

use Cms\Usuarios;

use function Cms\e;

?>
<p><a href="?p=usuario">Novo usuário</a></p>
<div class="rolar">
<table>
    <tr><th>Nome</th><th>E-mail</th><th>Papel</th><th>Último acesso</th><th></th></tr>
<?php foreach ($usuarios as $u) { ?>
    <tr>
        <td><?= e($u['nome']) ?><?= $u['ativo'] ? '' : ' (sem acesso)' ?></td>
        <td><?= e($u['email']) ?></td>
        <td><?= e(Usuarios::PAPEIS[$u['papel']]) ?></td>
        <td><?= $u['entrou_em'] ? e(date('d/m/Y H:i', strtotime($u['entrou_em']))) : 'Nunca' ?></td>
        <td><a href="?p=usuario&amp;id=<?= (int) $u['id'] ?>">Editar</a></td>
    </tr>
<?php } ?>
</table>
</div>
