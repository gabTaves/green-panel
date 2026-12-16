<?php

declare(strict_types=1);

/** Carrega o painel. Ele não depende do composer.json do site, só das bibliotecas que estão em vendor/. */

require_once dirname(__DIR__) . '/vendor/autoload.php';

spl_autoload_register(static function (string $classe): void {
    if (str_starts_with($classe, 'Cms\\')) {
        $arquivo = __DIR__ . '/nucleo/' . str_replace('\\', '/', substr($classe, 4)) . '.php';
        if (is_file($arquivo)) {
            require_once $arquivo;
        }
    }
});

require_once __DIR__ . '/nucleo/funcoes.php';
require_once __DIR__ . '/nucleo/html.php';
