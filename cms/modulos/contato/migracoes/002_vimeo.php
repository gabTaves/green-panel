<?php

use Cms\Banco;

return static function (): void {
    Banco::criarColuna('mod_contato', 'vimeo', 'texto');
};
