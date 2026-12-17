<?php

use Cms\Itens;

return static function (): void {
    Itens::criarTabela('mod_contato', [
        'whatsapp' => 'texto?',
        'mensagem' => 'traduzivel?',
        'telefone' => 'texto?',
        'telefone2' => 'texto?',
        'email' => 'texto?',
        'endereco' => 'longo?',
        'horario' => 'traduzivel?',
        'instagram' => 'texto?',
        'facebook' => 'texto?',
        'youtube' => 'texto?',
        'tiktok' => 'texto?',
        'linkedin' => 'texto?',
        'ordem' => 'inteiro',
    ]);
};
