<?php

/**
 * Cópias de segurança: baixar tudo ou uma das cópias do banco. Só o administrador abre.
 *
 * @var list<array{nome: string, dia: string, bytes: int}> $copias do banco, da mais nova para a mais antiga
 */

use function Cms\camposEscondidos;
use function Cms\e;
use function Cms\t;
use function Cms\tamanho;

?>
<p class="dica"><?= e(t('texto.copias')) ?></p>
<form method="post" action="?p=copias">
    <?= camposEscondidos() ?>
    <button name="acao" value="baixar-copia"><?= e(t('botao.baixar_tudo')) ?></button>
</form>

<h2 class="secao"><?= e(t('titulo.copias_do_banco')) ?></h2>
<p class="dica"><?= e(t('texto.copias_do_banco')) ?></p>
<?php if ($copias): ?>
<div class="rolar">
<table>
<?php foreach ($copias as $copia): ?>
    <tr>
        <td><?= e(date(t('formato.data'), (int) strtotime($copia['dia']))) ?></td>
        <td><?= e(tamanho($copia['bytes'])) ?></td>
        <td>
            <form method="post" action="?p=copias">
                <?= camposEscondidos(['arquivo' => $copia['nome']]) ?>
                <button class="simples" name="acao" value="baixar-copia"><?= e(t('botao.baixar')) ?></button>
            </form>
        </td>
    </tr>
<?php endforeach; ?>
</table>
</div>
<?php endif; ?>
