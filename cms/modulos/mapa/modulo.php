<?php

/**
 * Mapa do Google com o texto de como chegar.
 * As opções estão em Cms\Modulos, e os tipos de campo, em Cms\Campos.
 */
return [
    'nome' => 'Mapa',
    'singular' => 'mapa',
    'icone' => 'mapa',
    'tabela' => 'mod_mapa',
    'titulo' => 'busca',
    'unico' => true,
    'previa' => 'item',
    'campos' => [
        'busca' => [
            'rotulo' => 'Lugar no mapa',
            'tipo' => 'mapa',
            'obrigatorio' => true,
            'ajuda' => 'Cole o link do botão Compartilhar do Google Maps, ou escreva o endereço com a '
                . 'cidade ou o nome do lugar.',
        ],
        'texto' => [
            'rotulo' => 'Como chegar',
            'tipo' => 'texto_longo',
            'max' => 1000,
            'traduzir' => true,
            'ajuda' => 'Opcional.',
        ],
    ],
];
