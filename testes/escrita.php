<?php

declare(strict_types=1);

/** Confere as regras de docs/guia-de-codigo.md que dá para medir. */
function testarEscrita(string $projeto): void
{
    echo 'Escrita do código', PHP_EOL;
    $maximo = 120;
    // O guia pede um assunto por arquivo, em até umas 250 linhas. Acima de 300, é hora de dividir
    $linhasPorArquivo = 300;
    $longas = [];
    $misturadas = [];
    $grandes = [];
    foreach (arquivosDeCodigo($projeto) as $arquivo) {
        $nome = substr($arquivo, strlen($projeto) + 1);
        $linhas = file($arquivo, FILE_IGNORE_NEW_LINES);
        // Os textos da interface são uma lista, fácil de achar pela chave: podem passar
        if (count($linhas) > $linhasPorArquivo && !str_contains($nome, '/textos/')) {
            $grandes[] = "$nome: " . count($linhas) . ' linhas';
        }
        foreach ($linhas as $indice => $linha) {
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
    confere("arquivos com até $linhasPorArquivo linhas", $grandes === []);
    foreach ([...$longas, ...$misturadas, ...$grandes] as $onde) {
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
