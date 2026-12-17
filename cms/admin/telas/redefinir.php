<?php

/**
 * @var string $codigo veio no link do e-mail
 * @var bool $valido
 */

use function Cms\camposEscondidos;
use function Cms\e;
use function Cms\parte;
use function Cms\t;

?>
<?php if ($valido): ?>
<form method="post" action="?p=redefinir">
    <?= camposEscondidos(['codigo' => $codigo]) ?>
    <?= parte('_senha-nova') ?>
    <button name="acao" value="redefinir"><?= e(t('botao.salvar_senha')) ?></button>
</form>
<?php else: ?>
<p><?= e(t('texto.link_vencido')) ?></p>
<p><a href="?p=esqueci"><?= e(t('link.outro')) ?></a></p>
<?php endif; ?>
