<?php

/**
 * Várias fotos, com ordem e legenda. O <template> é a foto em branco que o JavaScript copia ao enviar outra.
 *
 * @var string $nome
 * @var array<string, mixed> $campo
 * @var string|null $valor a lista de fotos: veja Fotos
 */

use Cms\Formulario;
use Cms\Fotos;
use Cms\Imagens;
use Cms\Site;

use function Cms\atributos;
use function Cms\e;
use function Cms\parte;
use function Cms\t;

$maximo = $campo['max'] ?? Fotos::MAXIMO;
$umaFoto = static fn (string|int $posicao, array $foto = []): string => parte('campos/_foto', [
    'nomeNoFormulario' => "f[$nome][$posicao]",
    'foto' => $foto,
    'imagem' => Site::imagem($foto['id'] ?? 0),
]);
?>
<span class="rotulo" id="r-<?= e($nome) ?>"><?= e($campo['rotulo']) ?></span>
<ul class="fotos" data-max="<?= e($maximo) ?>">
<?php foreach (Fotos::abrir($valor) as $posicao => $foto): ?>
    <?= $umaFoto($posicao, $foto) ?>
<?php endforeach; ?>
</ul>
<template><?= $umaFoto('NOVA') ?></template>
<label class="botao mais-fotos">
    <span><?= e(t('botao.adicionar_fotos')) ?></span>
    <input <?= atributos([
        'type' => 'file',
        'multiple' => true,
        'name' => "arquivo_{$nome}[]",
        'accept' => Imagens::ACEITAS,
        'data-enviando' => t('texto.enviando'),
        'data-falha' => t('erro.envio'),
        'data-demais' => t('erro.fotos_demais', $maximo),
    ]) ?>>
</label>
<p class="erro-campo" role="alert"></p>
<p class="ajuda"><?= e(Formulario::ajudaDaImagem($campo)) ?></p>
