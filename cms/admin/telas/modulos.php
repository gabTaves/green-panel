<?php

/**
 * Liga e desliga os módulos. Só o administrador abre.
 *
 * @var array<string, array<string, mixed>> $modulos todos os deste site
 * @var list<string> $ligados
 * @var list<string> $avisos o que a atualização deixou fora do lugar, de Telas\Conta::modulos()
 */

use Cms\Config;

use function Cms\atributos;
use function Cms\camposEscondidos;
use function Cms\e;
use function Cms\t;

?>
<?php foreach ($avisos as $aviso): ?>
<p class="aviso erro" role="alert"><?= e($aviso) ?></p>
<?php endforeach; ?>
<p class="dica"><?= e(t('texto.modulos')) ?></p>
<form method="post" action="?p=modulos">
    <?= camposEscondidos() ?>
<?php foreach ($modulos as $slug => $modulo): ?>
    <label>
        <input <?= atributos([
            'type' => 'checkbox',
            'name' => "ligados[$slug]",
            'value' => '1',
            'checked' => in_array($slug, $ligados, true),
        ]) ?>>
        <?= e($modulo['nome']) ?>
    </label>
<?php endforeach; ?>
    <button name="acao" value="salvar-modulos"><?= e(t('botao.salvar')) ?></button>
</form>
<p class="dica versao"><?= e(t('texto.versao', Config::VERSAO)) ?></p>
