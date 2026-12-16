<?php

declare(strict_types=1);

namespace Cms;

/** As pastas com o conteúdo do site, que não vão por FTP: o painel cria as duas, já protegidas. */
final class Pastas
{
    public static function preparar(): void
    {
        foreach (['dados', 'uploads'] as $nome) {
            self::criar($nome);
            self::proteger($nome);
        }
    }

    private static function criar(string $nome): void
    {
        $pasta = Config::raiz($nome);
        if (!is_dir($pasta) && !@mkdir($pasta, 0755) && !is_dir($pasta)) {
            throw new \RuntimeException(
                "Não foi possível criar a pasta $nome/. Crie pela hospedagem, com permissão de escrita."
            );
        }
    }

    /** Sem a proteção, o banco poderia ser baixado pelo navegador: melhor parar do que seguir sem ela. */
    private static function proteger(string $nome): void
    {
        $modelo = __DIR__ . "/modelos/$nome.htaccess";
        $destino = Config::raiz("$nome/.htaccess");
        $atualizado = is_file($destino) && sha1_file($destino) === sha1_file($modelo);
        if (!$atualizado && !@copy($modelo, $destino) && !is_file($destino)) {
            throw new \RuntimeException("Sem permissão de escrita na pasta $nome/.");
        }
    }
}
