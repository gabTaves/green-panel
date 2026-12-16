<?php

/** @var list<array<string, mixed>> $registros do mais novo para o mais antigo */

use Cms\Datas;
use Cms\Itens;
use Cms\Modulos;

use function Cms\camposEscondidos;
use function Cms\e;
use function Cms\t;

?>
<div class="rolar">
<table>
    <tr>
        <th><?= e(t('campo.quando')) ?></th>
        <th><?= e(t('campo.quem')) ?></th>
        <th><?= e(t('campo.acao')) ?></th>
        <th></th>
    </tr>
<?php foreach ($registros as $registro): ?>
    <?php
    $acao = t('acao.' . $registro['acao']);
    $onde = Modulos::nomeDaTabela($registro['tabela']);
    ?>
    <tr>
        <td><?= e(Datas::comHora($registro['criado_em'])) ?></td>
        <td><?= e($registro['usuario'] ?: t('texto.sistema')) ?></td>
        <td><?= e(t('texto.registro', $acao, $onde, (int) $registro['item_id'])) ?></td>
        <td>
        <?php if (Itens::podeDesfazer($registro)): ?>
            <form method="post" action="?p=registro">
                <?= camposEscondidos(['id' => $registro['id']]) ?>
                <button class="simples" name="acao" value="desfazer"><?= e(t('botao.desfazer')) ?></button>
            </form>
        <?php endif; ?>
        </td>
    </tr>
<?php endforeach; ?>
</table>
</div>
