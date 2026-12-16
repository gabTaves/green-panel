<?php

/**
 * Faixa de fotos do topo do site, com ou sem texto.
 * As opções estão em Cms\Modulos, e os tipos de campo, em Cms\Campos.
 */
return [
    'nome' => 'Banners',
    'singular' => 'banner',
    'icone' => 'imagem',
    'tabela' => 'mod_banner',
    'titulo' => ['titulo', 'alt'],
    'foto' => 'imagem',
    'previa' => 'item',
    'campos' => [
        'imagem' => [
            'rotulo' => 'Foto',
            'tipo' => 'imagem',
            'obrigatorio' => true,
            'ajuda' => 'Deitada, com 1600 pixels de largura ou mais.',
        ],
        'imagem_celular' => [
            'rotulo' => 'Foto para celular',
            'tipo' => 'imagem',
            'tela' => 'celular',
            'ajuda' => 'Opcional. Em pé, com 1080 pixels de largura. Sem ela, o celular usa a foto de cima.',
        ],
        'titulo' => [
            'rotulo' => 'Título',
            'tipo' => 'texto',
            'max' => 120,
            'traduzir' => true,
            'ajuda' => 'Deixe vazio para um banner só de imagem.',
        ],
        'texto' => [
            'rotulo' => 'Texto',
            'tipo' => 'texto_longo',
            'max' => 300,
            'traduzir' => true,
        ],
        'botao' => [
            'rotulo' => 'Texto do botão',
            'tipo' => 'texto',
            'max' => 40,
            'traduzir' => true,
            'ajuda' => 'O botão só aparece quando há um link.',
        ],
        'link' => [
            'rotulo' => 'Link',
            'tipo' => 'url',
            'ajuda' => 'Uma página do site, como "contato", ou um endereço completo. No banner só de '
                . 'imagem, a foto inteira vira o link.',
        ],
        'de' => [
            'rotulo' => 'Entra no ar em',
            'tipo' => 'data',
        ],
        'ate' => [
            'rotulo' => 'Sai do ar depois de',
            'tipo' => 'data',
        ],
        'alt' => [
            'rotulo' => 'Descrição da foto',
            'tipo' => 'texto',
            'max' => 160,
            'traduzir' => true,
            'ajuda' => 'Para quem não enxerga a imagem. Se a foto tem texto, escreva-o aqui.',
        ],
        'ativo' => [
            'rotulo' => 'Mostrar no site',
            'tipo' => 'sim_nao',
            'padrao' => 1,
        ],
    ],
];
