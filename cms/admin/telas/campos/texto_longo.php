<?php

/**
 * Texto com várias linhas.
 *
 * @var string $nome
 * @var array<string, mixed> $campo
 * @var string|null $valor
 * @var string $idioma vazio quando o campo não tem tradução
 */

use Cms\Formulario;

use function Cms\atributos;
use function Cms\e;
use function Cms\parte;

$atributos = atributos(Formulario::atributos($nome, $campo, $idioma) + ['rows' => 3]);
?>
<?= parte('campos/_rotulo', ['nome' => $nome, 'campo' => $campo, 'idioma' => $idioma]) ?>
<textarea <?= $atributos ?>><?= e($valor) ?></textarea>
