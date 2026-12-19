<?php

/**
 * Como a página pode aparecer no Google, atualizado enquanto a pessoa digita (js/google.js).
 *
 * @var array<string, string> $google veja Telas\Formulario::previaDoGoogle()
 */

use function Cms\atributos;
use function Cms\e;
use function Cms\t;

?>
<div <?= atributos([
    'class' => 'previa-google',
    'data-google' => true,
    'data-titulo' => $google['titulo'],
    'data-descricao' => $google['descricao'],
    'data-titulo-padrao' => $google['tituloPadrao'],
    'data-descricao-padrao' => $google['descricaoPadrao'],
]) ?>>
    <p class="rotulo"><?= e(t('texto.previa_google')) ?></p>
    <span class="endereco"><?= e($google['endereco']) ?></span>
    <strong class="titulo-google"><?= e($google['tituloPadrao']) ?></strong>
    <span class="descricao-google"><?= e($google['descricaoPadrao']) ?></span>
    <small class="contagem" aria-live="polite"></small>
</div>
