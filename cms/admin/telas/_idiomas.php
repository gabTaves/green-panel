<?php

/** Os botões que escolhem em que idioma os textos aparecem no formulário. O JavaScript mostra esta parte. */

use Cms\Idiomas;

use function Cms\atributos;
use function Cms\e;
use function Cms\t;

?>
<div class="idiomas" role="group" aria-label="<?= e(t('campo.idioma')) ?>" hidden>
<?php foreach (Idiomas::lista() as $codigo => $nome): ?>
    <button <?= atributos([
        'type' => 'button',
        'data-idioma' => $codigo,
        'aria-pressed' => $codigo === Idiomas::padrao() ? 'true' : 'false',
    ]) ?>><?= e($nome) ?></button>
<?php endforeach; ?>
</div>
