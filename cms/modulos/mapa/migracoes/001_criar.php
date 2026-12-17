<?php

use Cms\Itens;

return static function (): void {
    Itens::criarTabela('mod_mapa', [
        'busca' => 'texto?',
        'texto' => 'traduzivel?',
        'ordem' => 'inteiro',
    ]);
};
