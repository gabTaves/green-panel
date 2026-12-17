<?php

/**
 * WhatsApp, telefones, e-mail, endereço, horário e redes sociais.
 * As opções estão em Cms\Modulos, e os tipos de campo, em Cms\Campos.
 */
return [
    'nome' => 'Contato e redes',
    'singular' => 'contato',
    'icone' => 'contato',
    'tabela' => 'mod_contato',
    'titulo' => 'email',
    'unico' => true,
    'previa' => 'item',
    'campos' => [
        'whatsapp' => [
            'rotulo' => 'WhatsApp',
            'tipo' => 'telefone',
            'ajuda' => 'Com DDD, como (11) 91234-5678. De outro país, comece com + e o código.',
        ],
        'mensagem' => [
            'rotulo' => 'Mensagem inicial do WhatsApp',
            'tipo' => 'texto',
            'max' => 160,
            'traduzir' => true,
            'ajuda' => 'Opcional. A conversa já abre com este texto escrito.',
        ],
        'telefone' => [
            'rotulo' => 'Telefone',
            'tipo' => 'telefone',
        ],
        'telefone2' => [
            'rotulo' => 'Outro telefone',
            'tipo' => 'telefone',
        ],
        'email' => [
            'rotulo' => 'E-mail',
            'tipo' => 'email',
        ],
        'endereco' => [
            'rotulo' => 'Endereço',
            'tipo' => 'texto_longo',
            'max' => 300,
        ],
        'horario' => [
            'rotulo' => 'Horário de atendimento',
            'tipo' => 'texto_longo',
            'max' => 300,
            'traduzir' => true,
        ],
        'instagram' => [
            'rotulo' => 'Instagram',
            'tipo' => 'rede',
            'base' => 'https://www.instagram.com/',
            'ajuda' => 'O nome do perfil ou o endereço completo. Vale para todas as redes.',
        ],
        'facebook' => [
            'rotulo' => 'Facebook',
            'tipo' => 'rede',
            'base' => 'https://www.facebook.com/',
        ],
        'youtube' => [
            'rotulo' => 'YouTube',
            'tipo' => 'rede',
            'base' => 'https://www.youtube.com/@',
        ],
        'tiktok' => [
            'rotulo' => 'TikTok',
            'tipo' => 'rede',
            'base' => 'https://www.tiktok.com/@',
        ],
        'linkedin' => [
            'rotulo' => 'LinkedIn',
            'tipo' => 'rede',
            'base' => 'https://www.linkedin.com/company/',
        ],
        'vimeo' => [
            'rotulo' => 'Vimeo',
            'tipo' => 'rede',
            'base' => 'https://vimeo.com/',
        ],
    ],
];
