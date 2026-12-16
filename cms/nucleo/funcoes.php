<?php

declare(strict_types=1);

namespace Cms;

/** Escapa um texto para mostrar no HTML. */
function e(string|int|float|null $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Só os números do telefone, com o código do país, para links do WhatsApp e tel:. Sem +, vale o país do config. */
function telefone(string $telefone): string
{
    $numeros = (string) preg_replace('/\D/', '', $telefone);

    return str_starts_with(ltrim($telefone), '+') ? $numeros : Config::painel('pais', '55') . ltrim($numeros, '0');
}

/** Data e hora no formato guardado no banco. */
function agora(int $segundos = 0): string
{
    return date('Y-m-d H:i:s', time() + $segundos);
}

/** Um texto enviado por formulário, sem espaços nas pontas. */
function post(string $nome, int $limite = 190): string
{
    $valor = $_POST[$nome] ?? '';

    return is_string($valor) ? mb_substr(trim(mb_scrub($valor)), 0, $limite) : '';
}

/** Uma senha enviada por formulário, exatamente como foi digitada. */
function postSenha(string $nome): string
{
    $valor = $_POST[$nome] ?? '';

    return is_string($valor) ? $valor : '';
}

/** "128M" vira o número de bytes. */
function bytes(string $valor): int
{
    $unidade = ['k' => 1024, 'm' => 1048576, 'g' => 1073741824][strtolower(substr(trim($valor), -1))] ?? 1;

    return (int) $valor * $unidade;
}

/** Um texto do painel, no idioma escolhido em cms/config.php. Os valores entram no lugar de %s e %d. */
function t(string $chave, string|int ...$valores): string
{
    static $textos = [];
    $idioma = (string) Config::painel('idioma_painel', 'pt-br');
    $textos[$idioma] ??= require __DIR__ . '/textos/' . basename($idioma) . '.php';
    $texto = $textos[$idioma][$chave] ?? $chave;

    return $valores ? vsprintf($texto, $valores) : $texto;
}
