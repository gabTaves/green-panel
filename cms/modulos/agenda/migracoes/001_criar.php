<?php

use Cms\Itens;

return static function (): void {
    Itens::criarTabela('mod_agenda', [
        'titulo' => 'traduzivel?',
        'data' => 'data?',
        'data_fim' => 'data?',
        'hora' => 'texto?',
        'local' => 'traduzivel?',
        'texto' => 'traduzivel?',
        'imagem' => 'inteiro?',
        'link' => 'texto?',
        'botao' => 'traduzivel?',
        'ativo' => 'inteiro',
        'ordem' => 'inteiro',
    ]);
};
