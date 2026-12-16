<?php

use Cms\Banco;

return static function (): void {
    Banco::criarTabela('cms_modulos_desligados', ['slug' => 'texto'], unicas: ['slug']);
};
