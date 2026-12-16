<?php

/**
 * Álbuns de fotos com legenda.
 * As opções estão em Cms\Modulos, e os tipos de campo, em Cms\Campos.
 */
return [
    'nome' => 'Galeria',
    'singular' => 'álbum',
    'icone' => 'galeria',
    'tabela' => 'mod_galeria',
    'titulo' => 'titulo',
    'foto' => 'fotos',
    'previa' => 'item',
    'campos' => [
        'titulo' => [
            'rotulo' => 'Nome do álbum',
            'tipo' => 'texto',
            'max' => 120,
            'traduzir' => true,
            'ajuda' => 'Opcional, se o site tem um álbum só.',
        ],
        'texto' => [
            'rotulo' => 'Texto',
            'tipo' => 'texto_longo',
            'max' => 500,
            'traduzir' => true,
        ],
        'fotos' => [
            'rotulo' => 'Fotos',
            'tipo' => 'imagens',
            'obrigatorio' => true,
            'max' => 100,
            'ajuda' => 'A primeira é a capa. Você pode escolher várias de uma vez.',
        ],
        'ativo' => [
            'rotulo' => 'Mostrar no site',
            'tipo' => 'sim_nao',
            'padrao' => 1,
        ],
    ],
];
