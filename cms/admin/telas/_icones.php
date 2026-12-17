<?php

/**
 * Desenhos dos ícones, em 24 x 24, para o atributo "d" de um <path>. Cada parte do desenho tem a sua linha.
 * Um módulo escolhe o seu pelo nome, na opção "icone".
 */
$partes = [
    'inicio' => [
        'M3 11l9-8 9 8v10h-6v-6H9v6H3z',
    ],
    'imagem' => [
        'M3 5h18v14H3z',
        'M3 16l5-5 5 5 3-3 5 4',
    ],
    'imagens' => [
        'M4 4h7v7H4z',
        'M13 4h7v7h-7z',
        'M4 13h7v7H4z',
        'M13 13h7v7h-7z',
    ],
    'galeria' => [
        'M7 3h14v14H7z',
        'M3 7v14h14',
        'M7 14l4-4 4 4 2-2 4 4',
    ],
    'contato' => [
        'M5 3h4l2 5-2.5 2a12 12 0 0 0 5.5 5.5l2-2.5 5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2z',
    ],
    'modulos' => [
        'M7 6h10a4 4 0 0 1 0 8H7a4 4 0 0 1 0-8z',
        'M17 12.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z',
        'M5 19h14',
    ],
    'mapa' => [
        'M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.8 12 21 12 21z',
        'M12 12a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z',
    ],
    'janela' => [
        'M3 4h18v16H3z',
        'M3 9h18',
        'M17.5 6.5h.01',
        'M8 14h8',
    ],
    'texto' => [
        'M5 6h14',
        'M5 11h14',
        'M5 16h9',
    ],
    'agenda' => [
        'M4 6h16v14H4z',
        'M4 10h16',
        'M8 3v4',
        'M16 3v4',
    ],
    'usuarios' => [
        'M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7z',
        'M3 20c0-4 3-6 6-6s6 2 6 6',
        'M16 4.5a3.5 3.5 0 0 1 0 6.5',
        'M18 14.5c2 .8 3 2.7 3 5.5',
    ],
    'trabalho' => [
        'M3 8h18v12H3z',
        'M8 8V4h8v4',
        'M3 13h18',
        'M12 12v2',
    ],
    'escudo' => [
        'M12 3l8 3v6c0 4.5-3.2 7.7-8 9-4.8-1.3-8-4.5-8-9V6z',
        'M8.5 12l2.5 2.5 4.5-5',
    ],
    'conta' => [
        'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8z',
        'M4 21c0-4.5 3.5-7 8-7s8 2.5 8 7',
    ],
    'copias' => [
        'M12 4v11',
        'M7 10.5l5 5 5-5',
        'M4 20h16',
    ],
    'menu' => [
        'M4 7h16',
        'M4 12h16',
        'M4 17h16',
    ],
    'email' => [
        'M3 5h18v14H3z',
        'M3 6l9 7 9-7',
    ],
    'paginas' => [
        'M6 3h9l4 4v14H6z',
        'M14 3v5h5',
        'M9 12h7',
        'M9 16h7',
    ],
    'integracoes' => [
        'M9 3v5',
        'M15 3v5',
        'M6 8h12v4a6 6 0 0 1-12 0z',
        'M12 18v3',
    ],
    'no_ar' => [
        'M12 3v9',
        'M6.5 6.5a8 8 0 1 0 11 0',
    ],
    'registro' => [
        'M12 21a9 9 0 1 0-9-9',
        'M3 5v7h7',
        'M12 7v5l3 2',
    ],
];

return array_map('implode', $partes);
