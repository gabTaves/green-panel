<?php

use Cms\Itens;
use Cms\Modulos;
use Cms\Sessao;

use function Cms\e;
use function Cms\t;

?>
<div class="rolar">
<table>
    <tr><th><?= e(t('campo.quando')) ?></th><th><?= e(t('campo.quem')) ?></th><th><?= e(t('campo.acao')) ?></th><th></th></tr>
<?php foreach ($registros as $r) { ?>
    <tr>
        <td><?= e(date(t('formato.data_hora'), strtotime($r['criado_em']))) ?></td>
        <td><?= e($r['usuario'] === '' ? t('texto.sistema') : $r['usuario']) ?></td>
        <td><?= e(t('texto.registro', t('acao.' . $r['acao']), Modulos::nomeDaTabela($r['tabela']), (int) $r['item_id'])) ?></td>
        <td>
        <?php if (Itens::podeDesfazer($r)) { ?>
            <form method="post" action="?p=registro">
                <input type="hidden" name="token" value="<?= e(Sessao::token()) ?>">
                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                <button class="simples" name="acao" value="desfazer"><?= e(t('botao.desfazer')) ?></button>
            </form>
        <?php } ?>
        </td>
    </tr>
<?php } ?>
</table>
</div>
