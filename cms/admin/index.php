<?php

declare(strict_types=1);

$raiz = dirname(__DIR__, 2);
require $raiz . '/vendor/autoload.php';

Cms\Painel::atender($raiz);
