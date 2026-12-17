<?php

/**
 * @var string $nome
 * @var array<string, mixed> $campo com opcoes: valor => texto
 * @var string|int|null $valor
 */

use Cms\Formulario;

use function Cms\atributos;
use function Cms\e;

$id = Formulario::id($nome);
?>
<label for="<?= e($id) ?>"><?= e($campo['rotulo']) ?></label>
<select <?= atributos([
    'id' => $id,
    'name' => "f[$nome]",
    'aria-describedby' => empty($campo['ajuda']) ? null : "ajuda-$nome",
]) ?>>
<?php foreach ($campo['opcoes'] as $opcao => $texto): ?>
    <option <?= atributos([
        'value' => $opcao,
        'selected' => (string) $opcao === (string) $valor,
    ]) ?>><?= e($texto) ?></option>
<?php endforeach; ?>
</select>
