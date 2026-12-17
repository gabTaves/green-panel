<?php

/**
 * Janela que abre por cima da página, para avisos e promoções.
 * As opções estão em Cms\Modulos, e os tipos de campo, em Cms\Campos.
 */
return [
    'nome' => 'Pop-up',
    'singular' => 'pop-up',
    'icone' => 'janela',
    'tabela' => 'mod_popup',
    'titulo' => ['titulo', 'alt'],
    'foto' => 'imagem',
    'previa' => 'item',
    'janela' => true,
    'algum' => ['imagem', 'titulo', 'texto'],
    'dica' => 'Aparece um por vez: o primeiro da lista que estiver no ar.',
    'campos' => [
        'imagem' => [
            'rotulo' => 'Foto',
            'tipo' => 'imagem',
            'ajuda' => 'Com 1000 pixels de largura. Sozinha e com link, a foto toda fica clicável.',
        ],
        'titulo' => [
            'rotulo' => 'Título',
            'tipo' => 'texto',
            'max' => 120,
            'traduzir' => true,
        ],
        'texto' => [
            'rotulo' => 'Texto',
            'tipo' => 'texto_longo',
            'max' => 500,
            'traduzir' => true,
        ],
        'link' => [
            'rotulo' => 'Link',
            'tipo' => 'url',
            'ajuda' => 'Uma página do site, como "contato", ou um endereço completo.',
        ],
        'botao' => [
            'rotulo' => 'Texto do botão',
            'tipo' => 'texto',
            'max' => 40,
            'traduzir' => true,
            'ajuda' => 'O botão só aparece quando há um link.',
        ],
        'dias' => [
            'rotulo' => 'Para quem já fechou, mostrar de novo',
            'tipo' => 'escolha',
            'padrao' => '7',
            'opcoes' => [
                '0' => 'Na próxima visita',
                '1' => 'Depois de 1 dia',
                '7' => 'Depois de 7 dias',
                '30' => 'Depois de 30 dias',
            ],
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
