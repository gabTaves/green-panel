<?php

use Cms\Itens;

return static function (): void {
    Itens::criarTabela('mod_popup', [
        'imagem' => 'inteiro?',
        'titulo' => 'traduzivel?',
        'texto' => 'traduzivel?',
        'link' => 'texto?',
        'botao' => 'traduzivel?',
        'dias' => 'inteiro?',
        'de' => 'data?',
        'ate' => 'data?',
        'alt' => 'traduzivel?',
        'ativo' => 'inteiro',
        'ordem' => 'inteiro',
    ]);
};
