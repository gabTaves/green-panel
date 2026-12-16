<?php

/** @var list<array<string, mixed>> $usuarios */

use Cms\Datas;

use function Cms\e;
use function Cms\t;

?>
<p><a href="?p=usuario"><?= e(t('botao.usuario_novo')) ?></a></p>
<div class="rolar">
<table>
    <tr>
        <th scope="col"><?= e(t('campo.nome')) ?></th>
        <th scope="col"><?= e(t('campo.email')) ?></th>
        <th scope="col"><?= e(t('campo.papel')) ?></th>
        <th scope="col"><?= e(t('campo.ultimo_acesso')) ?></th>
        <th scope="col"><?= e(t('campo.opcoes')) ?></th>
    </tr>
<?php foreach ($usuarios as $usuario): ?>
    <?php
    $semAcesso = $usuario['ativo'] ? '' : ' (' . t('texto.sem_acesso') . ')';
    $ultimoAcesso = $usuario['entrou_em'] ? Datas::comHora($usuario['entrou_em']) : t('texto.nunca');
    ?>
    <tr>
        <td><?= e($usuario['nome'] . $semAcesso) ?></td>
        <td><?= e($usuario['email']) ?></td>
        <td><?= e(t('papel.' . $usuario['papel'])) ?></td>
        <td><?= e($ultimoAcesso) ?></td>
        <td><a href="?p=usuario&amp;id=<?= e($usuario['id']) ?>"><?= e(t('botao.editar')) ?></a></td>
    </tr>
<?php endforeach; ?>
</table>
</div>
