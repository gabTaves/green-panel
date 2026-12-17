<?php

/**
 * @var string $nome
 * @var array<string, mixed> $campo
 * @var int|string|null $valor
 */

use function Cms\atributos;
use function Cms\e;

?>
<label class="marcar">
    <input <?= atributos(['type' => 'checkbox', 'name' => "f[$nome]", 'value' => '1', 'checked' => (bool) $valor]) ?>>
    <?= e($campo['rotulo']) ?>
</label>
