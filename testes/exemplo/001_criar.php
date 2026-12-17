<?php

return static function (): void {
    Cms\Itens::criarTabela('mod_exemplo', ['titulo' => 'traduzivel', 'preco' => 'decimal?', 'ordem' => 'inteiro']);
};
