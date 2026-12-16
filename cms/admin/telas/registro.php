<?php

/**
 * Quem mudou o quê, do mais novo para o mais antigo.
 *
 * @var list<array<string, mixed>> $linhas de cms_registro
 * @var int $pagina
 * @var int $paginas
 */

use Cms\Datas;
use Cms\Itens;
use Cms\Modulos;

use function Cms\camposEscondidos;
use function Cms\e;
use function Cms\parte;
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
<?php foreach ($linhas as $registro): ?>
    <?php
    $acao = t('acao.' . $registro['acao']);
    $onde = Modulos::nomeDaTabela($registro['tabela']);
    $numero = (int) $registro['item_id']; // 0 quando a mudança foi no módulo inteiro
    $oQueFez = $numero ? t('texto.registro', $acao, $onde, $numero) : t('texto.registro_modulo', $acao, $onde);
    ?>
    <tr>
        <td><?= e(Datas::comHora($registro['criado_em'])) ?></td>
        <td><?= e($registro['usuario'] ?: t('texto.sistema')) ?></td>
        <td><?= e($oQueFez) ?></td>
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
<?= parte('_paginas', ['tela' => 'registro', 'pagina' => $pagina, 'paginas' => $paginas]) ?>
