<?php

return static function (): void {
    Cms\Banco::criarColuna('mod_exemplo', 'link', 'texto');
    Cms\Banco::criarColuna('mod_exemplo', 'link', 'texto'); // repetir não pode dar erro
};
