<?php

/**
 * Uma foto. O JavaScript envia assim que a pessoa escolhe. Sem ele, o arquivo vai junto com o formulário.
 *
 * @var string $nome
 * @var array<string, mixed> $campo
 * @var int|string|null $valor número da imagem
 */

use Cms\Formulario;
use Cms\Imagens;
use Cms\Site;

use function Cms\atributos;
use function Cms\e;
use function Cms\t;

$foto = Site::imagem((int) $valor);
$ehDoCelular = ($campo['tela'] ?? '') === 'celular';
?>
<span class="rotulo" id="r-<?= e($nome) ?>"><?= e($campo['rotulo']) ?></span>
<div class="envio">
    <img <?= atributos(['src' => $foto['src'] ?? '', 'alt' => '', 'hidden' => !$foto]) ?>>
    <label class="botao">
        <span><?= e(t($foto ? 'botao.trocar_foto' : 'botao.escolher_foto')) ?></span>
        <input <?= atributos([
            'type' => 'file',
            'name' => "arquivo_$nome",
            'accept' => Imagens::ACEITAS,
            'aria-labelledby' => "r-$nome",
            'data-tela' => $ehDoCelular ? 390 : 1280,
            'data-trocar' => t('botao.trocar_foto'),
            'data-enviando' => t('texto.enviando'),
            'data-falha' => t('erro.envio'),
        ]) ?>>
    </label>
    <input <?= atributos(['type' => 'hidden', 'name' => "f[$nome]", 'value' => $valor ?: '']) ?>>
</div>
<?php if (empty($campo['obrigatorio'])): ?>
<button <?= atributos([
    'type' => 'button',
    'class' => 'texto',
    'data-tirar' => t('botao.escolher_foto'),
    'hidden' => !$foto,
]) ?>><?= e(t('botao.tirar_foto')) ?></button>
<?php endif; ?>
<p class="erro-campo" role="alert"></p>
<p class="ajuda"><?= e(Formulario::ajudaDaImagem($campo)) ?></p>
