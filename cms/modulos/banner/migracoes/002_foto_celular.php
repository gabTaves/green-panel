<?php

use Cms\Banco;

return static function (): void {
    Banco::criarColuna('mod_banner', 'imagem_celular', 'inteiro');
};
