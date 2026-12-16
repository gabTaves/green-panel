<?php

declare(strict_types=1);

namespace Cms;

/** As pastas com o conteúdo do site, que não vão por FTP: o painel cria as duas, já protegidas. */
final class Pastas
{
    public static function preparar(): void
    {
        foreach (['dados', 'uploads'] as $nome) {
            $pasta = Config::raiz($nome);
            if (!is_dir($pasta) && !@mkdir($pasta, 0755) && !is_dir($pasta)) {
                throw new \RuntimeException("Não foi possível criar a pasta $nome/. Crie pela hospedagem, com permissão de escrita.");
            }
            // Sem a proteção, o banco poderia ser baixado pelo navegador: melhor parar do que seguir sem ela
            if (!is_file("$pasta/.htaccess") && !@copy(__DIR__ . "/modelos/$nome.htaccess", "$pasta/.htaccess")) {
                throw new \RuntimeException("Sem permissão de escrita na pasta $nome/.");
            }
        }
    }
}
