<?php

/**
 * O rótulo de um campo de texto. Com tradução, diz também o idioma.
 *
 * @var string $nome
 * @var array<string, mixed> $campo
 * @var string $idioma
 */

use Cms\Formulario;

use function Cms\e;

$nomeDoIdioma = Formulario::nomeDoIdioma($idioma);
?>
<label for="<?= e(Formulario::id($nome, $idioma)) ?>">
    <?= e($campo['rotulo']) ?>
<?php if ($nomeDoIdioma !== ''): ?>
    <small><?= e($nomeDoIdioma) ?></small>
<?php endif; ?>
</label>
