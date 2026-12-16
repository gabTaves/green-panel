<?php

use Cms\Itens;

return static function (): void {
    Itens::criarTabela('mod_galeria', [
        'titulo' => 'traduzivel?',
        'texto' => 'traduzivel?',
        'fotos' => 'longo?',
        'ativo' => 'inteiro',
        'ordem' => 'inteiro',
    ]);
};
