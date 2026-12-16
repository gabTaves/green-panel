<?php

declare(strict_types=1);

ini_set('display_errors', '0'); // os erros vão para o registro do servidor, e não para a tela

require dirname(__DIR__) . '/autoload.php';

Cms\Painel::atender(dirname(__DIR__, 2));
