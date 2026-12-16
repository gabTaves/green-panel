<?php

/**
 * Um campo de texto repetido para cada idioma do site. O JavaScript mostra um por vez.
 *
 * @var string $nome
 * @var array<string, mixed> $campo
 * @var array<string, string> $textos código do idioma => texto
 * @var string $arquivoDoTipo campos/texto ou campos/texto_longo
 */

use function Cms\e;
use function Cms\parte;

?>
<?php foreach ($textos as $idioma => $texto): ?>
<div data-em="<?= e($idioma) ?>">
    <?= parte($arquivoDoTipo, ['nome' => $nome, 'campo' => $campo, 'valor' => $texto, 'idioma' => $idioma]) ?>
</div>
<?php endforeach; ?>
