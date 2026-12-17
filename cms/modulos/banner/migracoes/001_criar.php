<?php

use Cms\Itens;

return static function (): void {
    Itens::criarTabela('mod_banner', [
        'imagem' => 'inteiro?',
        'titulo' => 'traduzivel?',
        'texto' => 'traduzivel?',
        'botao' => 'traduzivel?',
        'link' => 'texto?',
        'de' => 'data?',
        'ate' => 'data?',
        'alt' => 'traduzivel?',
        'ativo' => 'inteiro',
        'ordem' => 'inteiro',
    ]);
};
