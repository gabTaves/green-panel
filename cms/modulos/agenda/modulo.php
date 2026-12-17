<?php

/**
 * Eventos com data. Saem do site sozinhos quando passam.
 * As opções estão em Cms\Modulos, e os tipos de campo, em Cms\Campos.
 */
return [
    'nome' => 'Agenda',
    'singular' => 'evento',
    'icone' => 'agenda',
    'tabela' => 'mod_agenda',
    'titulo' => 'titulo',
    'foto' => 'imagem',
    'previa' => 'item',
    'datas' => ['data', 'data_fim'],
    'dica' => 'Em ordem de data. O evento sai do site sozinho no dia seguinte ao fim.',
    'campos' => [
        'titulo' => [
            'rotulo' => 'Nome do evento',
            'tipo' => 'texto',
            'max' => 120,
            'obrigatorio' => true,
            'traduzir' => true,
        ],
        'data' => [
            'rotulo' => 'Data',
            'tipo' => 'data',
            'obrigatorio' => true,
        ],
        'data_fim' => [
            'rotulo' => 'Até',
            'tipo' => 'data',
            'ajuda' => 'Só se durar mais de um dia.',
        ],
        'hora' => [
            'rotulo' => 'Horário',
            'tipo' => 'hora',
        ],
        'local' => [
            'rotulo' => 'Local',
            'tipo' => 'texto',
            'max' => 160,
            'traduzir' => true,
        ],
        'texto' => [
            'rotulo' => 'Descrição',
            'tipo' => 'texto_longo',
            'max' => 1000,
            'traduzir' => true,
        ],
        'imagem' => [
            'rotulo' => 'Foto',
            'tipo' => 'imagem',
            'ajuda' => 'Opcional.',
        ],
        'link' => [
            'rotulo' => 'Link',
            'tipo' => 'url',
            'ajuda' => 'Opcional. Uma página do site, como "contato", ou um endereço completo, como o da '
                . 'venda de ingressos.',
        ],
        'botao' => [
            'rotulo' => 'Texto do botão',
            'tipo' => 'texto',
            'max' => 40,
            'traduzir' => true,
            'ajuda' => 'O botão só aparece quando há um link.',
        ],
        'ativo' => [
            'rotulo' => 'Mostrar no site',
            'tipo' => 'sim_nao',
            'padrao' => 1,
        ],
    ],
];
