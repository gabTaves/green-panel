<?php

/** Escolhas deste site. Senhas não entram aqui: ficam no mail/.env. */
return [
    // Nome e logo do painel. É o único lugar para trocar.
    'nome' => 'Green Panel',
    'assinatura' => 'by Nova Studio',
    'logo' => '', // arquivo dentro de cms/admin/, por exemplo 'logo.svg'. Vazio, aparece o nome

    'site' => 'Nome do site',

    // O primeiro é o principal: aparece quando falta a tradução
    'idiomas' => ['pt-br' => 'Português'],
    // 'idiomas' => ['pt-br' => 'Português', 'en' => 'English', 'es' => 'Español'],

    'fuso' => 'America/Sao_Paulo',
];
