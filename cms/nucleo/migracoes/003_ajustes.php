<?php

use Cms\Banco;
use Cms\Config;

return static function (): void {
    Banco::criarTabela('cms_ajustes', ['nome' => 'texto', 'valor' => 'longo?'], unicas: ['nome']);

    // Na versão 0.14.0, os códigos ficavam no mail/.env
    $doEnv = ['google' => 'CMS_GOOGLE', 'pixel' => 'CMS_PIXEL', 'verificacao' => 'CMS_GOOGLE_VERIFICACAO'];
    foreach ($doEnv as $nome => $variavel) {
        $valor = Config::ler($variavel);
        if ($valor !== '') {
            Banco::inserir('cms_ajustes', ['nome' => $nome, 'valor' => $valor], ignorarRepetido: true);
        }
    }
};
