<?php

/**
 * O ícone do site (o da aba do navegador e o da tela do celular) e a imagem que aparece quando alguém compartilha
 * um link do site. Só o administrador muda. Ao publicar, Cms\Identidade gera os tamanhos do ícone; o site lê com
 * cmsIdentidade(). As opções estão em Cms\Modulos, e os tipos de campo, em Cms\Campos.
 */
return [
    'nome' => 'Identidade do site',
    'singular' => 'identidade',
    'icone' => 'imagem',
    'tabela' => 'mod_identidade',
    'titulo' => 'nome',
    'unico' => true,
    'papel' => 'administrador',
    'foto' => 'icone',
    'foto_inteira' => true,
    'campos' => [
        'icone' => [
            'rotulo' => 'Ícone do site',
            'tipo' => 'imagem',
            'quadrada' => true,
            'minimo' => [512, 512],
            'formatos' => ['png', 'jpg'],
            'ajuda' => 'PNG ou JPG quadrado, com pelo menos 512 x 512. Aparece na aba do navegador e na tela do '
                . 'celular. Sem ele, o site usa o ícone que já tem.',
        ],
        'nome' => [
            'rotulo' => 'Nome no celular',
            'tipo' => 'texto',
            'max' => 30,
            'ajuda' => 'Opcional. O nome curto embaixo do ícone, quando alguém salva o site na tela do celular.',
        ],
        'imagem' => [
            'rotulo' => 'Imagem de compartilhamento',
            'tipo' => 'imagem',
            'minimo' => [1200, 630],
            'ajuda' => 'Aparece quando alguém compartilha um link do site no WhatsApp ou nas redes. O melhor tamanho '
                . 'é 1200 x 630. Uma página com imagem própria usa a dela.',
        ],
    ],
];
