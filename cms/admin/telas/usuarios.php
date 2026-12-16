<?php

use function Cms\e;
use function Cms\t;

?>
<p><a href="?p=usuario"><?= e(t('botao.usuario_novo')) ?></a></p>
<div class="rolar">
<table>
    <tr><th><?= e(t('campo.nome')) ?></th><th><?= e(t('campo.email')) ?></th><th><?= e(t('campo.papel')) ?></th><th><?= e(t('campo.ultimo_acesso')) ?></th><th></th></tr>
<?php foreach ($usuarios as $u) { ?>
    <tr>
        <td><?= e($u['nome']) ?><?= $u['ativo'] ? '' : ' (' . e(t('texto.sem_acesso')) . ')' ?></td>
        <td><?= e($u['email']) ?></td>
        <td><?= e(t('papel.' . $u['papel'])) ?></td>
        <td><?= $u['entrou_em'] ? e(date(t('formato.data_hora'), strtotime($u['entrou_em']))) : e(t('texto.nunca')) ?></td>
        <td><a href="?p=usuario&amp;id=<?= (int) $u['id'] ?>"><?= e(t('botao.editar')) ?></a></td>
    </tr>
<?php } ?>
</table>
</div>
