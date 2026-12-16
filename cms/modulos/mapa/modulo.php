<?php

return [
    'nome' => 'Mapa',
    'singular' => 'mapa',
    'icone' => 'mapa',
    'tabela' => 'mod_mapa',
    'titulo' => 'busca',
    'unico' => true,
    'previa' => 'item',
    'campos' => [
        'busca' => ['rotulo' => 'Lugar no mapa', 'tipo' => 'texto', 'obrigatorio' => true, 'ajuda' => 'Como você procuraria no Google Maps: o endereço com a cidade ou o nome do lugar. Depois de salvar, abra o link e confira se é o ponto certo.'],
        'texto' => ['rotulo' => 'Como chegar', 'tipo' => 'texto_longo', 'max' => 1000, 'traduzir' => true, 'ajuda' => 'Opcional.'],
    ],
];
