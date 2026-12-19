<?php

use Cms\Itens;

return static function (): void {
    Itens::criarTabela('mod_identidade', [
        'icone' => 'inteiro?',
        'nome' => 'texto?',
        'imagem' => 'inteiro?',
        'ordem' => 'inteiro',
    ]);
};
