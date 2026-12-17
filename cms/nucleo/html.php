<?php

declare(strict_types=1);

namespace Cms;

/*
 * Peças para montar HTML sem misturar lógica com as tags. Servem para as telas do painel e para os blocos do site.
 */

/** Escapa um texto para mostrar no HTML. */
function e(string|int|float|null $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Escapa e mantém as quebras de linha que a pessoa digitou. */
function linhas(?string $texto): string
{
    return nl2br(e($texto));
}

/**
 * Atributos de uma tag, já escapados. Com null ou false, o atributo não aparece. Com true, aparece só o nome.
 *
 *   <a <?= atributos(['href' => $link, 'aria-label' => $rotulo ?: null]) ?>>
 *
 * @param array<string, string|int|bool|null> $lista
 */
function atributos(array $lista): string
{
    $partes = [];
    foreach ($lista as $nome => $valor) {
        if ($valor === null || $valor === false) {
            continue;
        }
        $partes[] = $valor === true ? $nome : $nome . '="' . e($valor) . '"';
    }

    return implode(' ', $partes);
}

/**
 * Foto que se adapta à tela: o navegador escolhe o menor arquivo que serve.
 *
 *   <?= foto($item['imagem'], $item['alt']) ?>
 *   <?= foto($item['imagem'], $item['alt'], '50vw', $item['imagem_celular'], ['loading' => 'eager']) ?>
 *
 * @param array<string, mixed>|null $imagem como vem do painel: src, srcset, largura e altura
 * @param string $tamanho quanto da tela a foto ocupa, no formato do atributo sizes
 * @param array<string, mixed>|null $celular outra foto, para telas de até 767 pixels
 * @param array<string, string|int|bool|null> $atributos outros do <img>. Use 'loading' => 'eager' na foto do topo
 */
function foto(
    ?array $imagem,
    string $alt = '',
    string $tamanho = '100vw',
    ?array $celular = null,
    array $atributos = []
): string {
    if (!$imagem) {
        return '';
    }
    $img = '<img ' . atributos(array_merge([
        'src' => $imagem['src'],
        'srcset' => $imagem['srcset'] ?: null,
        'sizes' => $imagem['srcset'] ? $tamanho : null,
        'width' => $imagem['largura'] ?: null,
        'height' => $imagem['altura'] ?: null,
        'alt' => $alt,
        'loading' => 'lazy',
    ], $atributos)) . '>';

    return $celular ? '<picture>' . fonteParaCelular($celular) . $img . '</picture>' : $img;
}

/** @param array<string, mixed> $foto */
function fonteParaCelular(array $foto): string
{
    return '<source ' . atributos([
        'media' => '(max-width: 767px)',
        'srcset' => $foto['srcset'] ?: semEspacos($foto['src']),
        'sizes' => $foto['srcset'] ? '100vw' : null,
        'width' => $foto['largura'] ?: null,
        'height' => $foto['altura'] ?: null,
    ]) . '>';
}

/** No srcset, o espaço separa o endereço da largura. */
function semEspacos(string $endereco): string
{
    return str_replace(' ', '%20', $endereco);
}

/**
 * O token de segurança e os outros campos escondidos de um formulário do painel. Todo formulário precisa dele.
 *
 *   <?= camposEscondidos(['id' => $item['id']]) ?>
 *
 * @param array<string, string|int> $valores
 */
function camposEscondidos(array $valores = []): string
{
    $campos = '';
    foreach (['token' => Sessao::token()] + $valores as $nome => $valor) {
        $campos .= '<input ' . atributos(['type' => 'hidden', 'name' => $nome, 'value' => $valor]) . '>';
    }

    return $campos;
}

/** Um ícone de cms/admin/telas/_icones.php. Nome desconhecido vira o ícone de texto. */
function icone(string $nome): string
{
    static $desenhos = null;
    $desenhos ??= require Config::raiz('cms/admin/telas/_icones.php');
    $desenho = $desenhos[$nome] ?? $desenhos['texto'];

    return '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="' . e($desenho) . '"/></svg>';
}

/**
 * O HTML de um arquivo de cms/admin/telas/. Ele enxerga só as variáveis de $dados.
 *
 *   <?= parte('_senha-nova') ?>
 *
 * @param array<string, mixed> $dados
 */
function parte(string $arquivo, array $dados = []): string
{
    ob_start();
    try {
        (static function () use ($arquivo, $dados): void {
            extract($dados, EXTR_SKIP);
            require Config::raiz("cms/admin/telas/$arquivo.php");
        })();

        return (string) ob_get_contents();
    } finally {
        ob_end_clean(); // com erro no meio, o HTML pela metade não aparece
    }
}

/**
 * Um campo com o rótulo em volta, para os formulários simples do painel.
 *
 *   <?= campoSimples(t('campo.nome'), ['name' => 'nome', 'required' => true]) ?>
 *
 * @param array<string, string|int|bool|null> $atributos
 */
function campoSimples(string $rotulo, array $atributos): string
{
    return '<label>' . e($rotulo) . ' <input ' . atributos($atributos) . '></label>';
}
