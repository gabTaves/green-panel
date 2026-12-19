<?php

/**
 * Cópias de segurança: baixar tudo ou uma das cópias do banco. Só o administrador abre.
 *
 * @var list<array{nome: string, dia: string, bytes: int, versao: string}> $copias do banco, da mais nova para a
 *      mais antiga. A versão vem só nas de antes de uma atualização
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
    <?php
    $dia = date(t('formato.data'), (int) strtotime($copia['dia']));
    $tipo = $copia['versao'] === '' ? t('texto.copia_diaria') : t('texto.antes_de_atualizar', $copia['versao']);
    ?>
    <tr>
        <td><?= e($dia) ?></td>
        <td><?= e($tipo) ?></td>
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
