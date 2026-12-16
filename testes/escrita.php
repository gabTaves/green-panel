<?php

declare(strict_types=1);

/** Confere as regras de docs/guia-de-codigo.md que dá para medir. */
function testarEscrita(string $projeto): void
{
    echo 'Escrita do código', PHP_EOL;
    $maximo = 120;
    $longas = [];
    $misturadas = [];
    foreach (arquivosDeCodigo($projeto) as $arquivo) {
        $nome = substr($arquivo, strlen($projeto) + 1);
        foreach (file($arquivo, FILE_IGNORE_NEW_LINES) as $indice => $linha) {
            $onde = "$nome:" . ($indice + 1);
            if (mb_strlen($linha) > $maximo) {
                $longas[] = $onde;
            }
            // Chaves abrindo ou fechando em volta do HTML: use if: endif; e foreach: endforeach;
            if (preg_match('/<\?php \}|\{ \?>/', $linha)) {
                $misturadas[] = $onde;
            }
        }
    }
    confere("linhas com até $maximo letras", $longas === []);
    confere('modelos com if: endif; e foreach: endforeach;', $misturadas === []);
    foreach ([...$longas, ...$misturadas] as $onde) {
        echo "          $onde", PHP_EOL;
    }
}

/** @return list<string> */
function arquivosDeCodigo(string $projeto): array
{
    $arquivos = ["$projeto/index.php", "$projeto/exemplo.css"];
    foreach (['cms', 'testes'] as $pasta) {
        foreach (arquivosDaPasta("$projeto/$pasta") as $arquivo) {
            $caminho = str_replace('\\', '/', $arquivo->getPathname());
            $ehCodigo = in_array($arquivo->getExtension(), ['php', 'js', 'css'], true);
            $ehDosTestes = $caminho === __FILE__ || str_contains($caminho, '/testes/tmp/');
            if ($ehCodigo && !$ehDosTestes) {
                $arquivos[] = $caminho;
            }
        }
    }

    return $arquivos;
}
