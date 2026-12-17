<?php

declare(strict_types=1);

namespace Cms;

/** Muda valores do mail/.env sem mexer nos comentários nem nas outras linhas. */
final class Env
{
    /** @param array<string, string> $valores nome => valor novo */
    public static function gravar(array $valores): void
    {
        $arquivo = Config::raiz('mail/.env');
        $texto = is_file($arquivo) ? (string) file_get_contents($arquivo) : '';
        foreach ($valores as $nome => $valor) {
            $texto = self::trocar($texto, $nome, $valor);
        }

        // Grava ao lado e troca de uma vez: uma falha no meio não deixa o site sem as senhas
        $novo = "$arquivo.novo";
        $gravou = @file_put_contents($novo, $texto) === strlen($texto) && @rename($novo, $arquivo);
        if (!$gravou) {
            @unlink($novo);
            throw new Aviso(t('erro.env_gravar'));
        }
    }

    private static function trocar(string $texto, string $nome, string $valor): string
    {
        $linha = "$nome=" . self::entreAspas($valor);
        $expressao = '/^' . preg_quote($nome, '/') . '=[^\r\n]*/m';
        $trocado = (string) preg_replace_callback($expressao, static fn (): string => $linha, $texto, -1, $quantas);

        return $quantas ? $trocado : ltrim(rtrim($texto) . "\n$linha\n");
    }

    /** As aspas deixam a senha ter espaço, # e outros sinais que no .env têm significado. */
    private static function entreAspas(string $valor): string
    {
        return '"' . strtr($valor, ['\\' => '\\\\', '"' => '\\"', '$' => '\\$']) . '"';
    }
}
