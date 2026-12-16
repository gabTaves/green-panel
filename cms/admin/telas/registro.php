<?php

use Cms\Itens;
use Cms\Sessao;

use function Cms\e;

?>
<div class="rolar">
<table>
    <tr><th>Quando</th><th>Quem</th><th>O que fez</th><th></th></tr>
<?php foreach ($registros as $r) { ?>
    <tr>
        <td><?= e(date('d/m/Y H:i', strtotime($r['criado_em']))) ?></td>
        <td><?= e($r['usuario']) ?></td>
        <td><?= e($r['acao']) ?>: <?= e(str_replace('cms_', '', $r['tabela'])) ?> nº <?= (int) $r['item_id'] ?></td>
        <td>
        <?php if (Itens::podeDesfazer($r)) { ?>
            <form method="post" action="?p=registro">
                <input type="hidden" name="token" value="<?= e(Sessao::token()) ?>">
                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                <button class="simples" name="acao" value="desfazer">Voltar ao que era antes</button>
            </form>
        <?php } ?>
        </td>
    </tr>
<?php } ?>
</table>
</div>
