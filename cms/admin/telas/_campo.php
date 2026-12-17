<?php

/**
 * Um campo do formulário, com a ajuda embaixo.
 *
 * @var string $nome
 * @var array<string, mixed> $campo com "previa", o endereço da página em que ele aparece. Vazio, vale a do módulo
 * @var mixed $valor
 */

use Cms\Formulario;

use function Cms\atributos;
use function Cms\e;

// Os campos de imagem mostram a ajuda junto do botão de envio
$ajudaEmbaixo = !empty($campo['ajuda']) && !in_array($campo['tipo'], ['imagem', 'imagens'], true);
?>
<div <?= atributos([
    'class' => "campo {$campo['tipo']}",
    'data-campo' => $nome,
    'data-previa' => $campo['previa'] ?: null,
]) ?>>
    <?= Formulario::campo($nome, $campo, $valor) ?>
<?php if ($ajudaEmbaixo): ?>
    <p class="ajuda" id="ajuda-<?= e($nome) ?>"><?= e($campo['ajuda']) ?></p>
<?php endif; ?>
</div>
