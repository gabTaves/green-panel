<?php

/**
 * O modelo das escolhas do site. Num site, elas ficam em inc/painel/config.php: o npm run painel do Alicerce copia
 * este arquivo para lá na instalação. Senhas não entram aqui: ficam no mail/.env.
 */
return [
    // Nome e logo do painel. É o único lugar para trocar.
    'nome' => 'Green Panel',
    'logo' => 'assets/marca/simbolo.svg', // a partir de cms/admin/. Vazio, aparece só o nome
    'logo_escuro' => 'assets/marca/simbolo-escuro.svg',
    'favicon' => 'assets/marca/favicon.svg',
    'idioma_painel' => 'pt-br', // um arquivo de cms/nucleo/textos/

    // O nome do site: aparece no painel e no título padrão das páginas, como "Contato | Nome do site"
    'site' => 'Nome do site',

    // O primeiro é o principal: aparece quando falta a tradução
    'idiomas' => ['pt-br' => 'Português'],
    // 'idiomas' => ['pt-br' => 'Português', 'en' => 'English', 'es' => 'Español'],

    // Módulos deste site, na ordem do menu. Sem esta linha, valem todos os de cms/modulos/ e inc/painel/modulos/.
    // Destes, o administrador liga e desliga no painel, em Módulos
    // 'modulos' => ['banner', 'contato'],

    // Página que a prévia de cada módulo abre, a partir da raiz do site. Sem indicar, é a inicial
    'paginas' => [],

    // Um arquivo do site com os valores iniciais de cada módulo: ['contato' => ['email' => '...'], ...].
    // O formulário abre com eles, e cmsPagina() os usa até alguém publicar. Vazio, os de 'padrao' no modulo.php
    'iniciais' => '',

    // Código do país dos telefones digitados sem +
    'pais' => '55',

    'fuso' => 'America/Sao_Paulo',
];
