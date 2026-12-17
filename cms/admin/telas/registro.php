<?php

/**
 * Quem mudou o quê e quem entrou, do mais novo para o mais antigo.
 *
 * @var list<array<string, mixed>> $linhas de cms_registro
 * @var string $quem de quem é o registro. Vazio, de todos
 * @var array<int|string, string> $pessoas valor de $quem => nome
 * @var int $pagina
 * @var int $paginas
 */

use Cms\Datas;
use Cms\Itens;
use Cms\Registro;

use function Cms\atributos;
use function Cms\camposEscondidos;
use function Cms\e;
use function Cms\parte;
use function Cms\t;

?>
<form class="filtro">
    <input type="hidden" name="p" value="registro">
    <label>
        <?= e(t('campo.quem')) ?>
        <select name="quem">
        <?php foreach ($pessoas as $valor => $nome): ?>
            <option <?= atributos([
                'value' => $valor,
                'selected' => (string) $valor === $quem,
            ]) ?>><?= e($nome) ?></option>
        <?php endforeach; ?>
        </select>
    </label>
    <button class="simples"><?= e(t('botao.filtrar')) ?></button>
</form>
<?php if (!$linhas): ?>
<p class="vazio"><?= e(t('texto.registro_vazio')) ?></p>
    <?php return; ?>
<?php endif; ?>
<div class="rolar">
<table>
    <tr>
        <th scope="col"><?= e(t('campo.quando')) ?></th>
        <th scope="col"><?= e(t('campo.quem')) ?></th>
        <th scope="col"><?= e(t('campo.acao')) ?></th>
        <th scope="col"><?= e(t('campo.opcoes')) ?></th>
    </tr>
<?php foreach ($linhas as $registro): ?>
    <tr>
        <td><?= e(Datas::comHora($registro['criado_em'])) ?></td>
        <td><?= e(Registro::quem($registro)) ?></td>
        <td><?= e(Registro::frase($registro)) ?></td>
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
<?= parte('_paginas', [
    'tela' => 'registro',
    'pagina' => $pagina,
    'paginas' => $paginas,
    'filtro' => ['quem' => $quem],
]) ?>
