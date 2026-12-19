<?php

declare(strict_types=1);

namespace Cms;

/** Um texto do painel, no idioma escolhido em inc/painel/config.php. Os valores entram no lugar de %s e %d. */
function t(string $chave, string|int ...$valores): string
{
    static $textos = [];
    $idioma = (string) Config::painel('idioma_painel', 'pt-br');
    $textos[$idioma] ??= require __DIR__ . '/textos/' . basename($idioma) . '.php';
    $texto = $textos[$idioma][$chave] ?? $chave;

    return $valores ? vsprintf($texto, $valores) : $texto;
}

/** Um texto fixo dos blocos, como "Saiba mais", no idioma da página. A lista está em textos/site.php. */
function textoDoSite(string $chave): string
{
    static $textos = null;
    $textos ??= require __DIR__ . '/textos/site.php';

    return Idiomas::escolher($textos[$chave]);
}

/** Um texto enviado por formulário, sem espaços nas pontas. */
function post(string $nome, int $limite = 190): string
{
    return mb_substr(trim(mb_scrub(textoOuVazio($_POST[$nome] ?? ''))), 0, $limite);
}

/** Uma senha enviada por formulário, exatamente como foi digitada. */
function postSenha(string $nome): string
{
    return textoOuVazio($_POST[$nome] ?? '');
}

/** Um valor do endereço da página. O que veio no formulário passa na frente. */
function pedido(string $nome, string $padrao = ''): string
{
    return textoOuVazio($_POST[$nome] ?? $_GET[$nome] ?? $padrao);
}

/** Quem acessa pode mandar uma lista no lugar de um texto. Aqui ela vira vazio. */
function textoOuVazio(mixed $valor): string
{
    return is_string($valor) ? $valor : '';
}

/** Data e hora no formato guardado no banco. */
function agora(int $segundos = 0): string
{
    return date('Y-m-d H:i:s', time() + $segundos);
}

/** Telefone só com números e o código do país, como o WhatsApp pede. Sem o código, vale o país do config. */
function numeroCompleto(string $telefone): string
{
    $numeros = (string) preg_replace('/\D/', '', $telefone);
    // Com DDD, um número do Brasil tem até 11: mais que isso, o país já veio junto, mesmo sem o +
    $temPais = str_starts_with(ltrim($telefone), '+') || strlen($numeros) > 11;
    if ($numeros === '' || $temPais) {
        return $numeros;
    }

    return Config::painel('pais', '55') . ltrim($numeros, '0');
}


/** O href de um número para ligar. 0800, 4004, 190 e números sem DDD só funcionam discados como são. */
function linkDeTelefone(string $telefone): string
{
    $numeros = (string) preg_replace('/\D/', '', $telefone);
    $temMais = str_starts_with(ltrim($telefone), '+');
    $semDdd = strlen($numeros) < 10 || preg_match('/^0[3589]00/', $numeros) === 1;
    if (Config::painel('pais', '55') === '55' && $semDdd && !$temMais) {
        return "tel:$numeros";
    }

    return 'tel:+' . numeroCompleto($telefone);
}

/** "128M" vira o número de bytes. */
function bytes(string $valor): int
{
    $unidades = ['k' => 1024, 'm' => 1024 ** 2, 'g' => 1024 ** 3];
    $letra = strtolower(substr(trim($valor), -1));

    return (int) $valor * ($unidades[$letra] ?? 1);
}

/** 1572864 vira "1,5 MB". */
function tamanho(int $bytes): string
{
    $emMb = $bytes / 1024 ** 2;

    return $emMb >= 1 ? number_format($emMb, 1, ',', '.') . ' MB' : max(1, (int) round($bytes / 1024)) . ' KB';
}

/** JSON para guardar no banco, com acentos e barras legíveis. */
function paraJson(mixed $valor): string
{
    $opcoes = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION;

    return json_encode($valor, $opcoes | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
}

/** @return array<mixed> */
function deJson(?string $json): array
{
    return $json === null || $json === '' ? [] : json_decode($json, true, 512, JSON_THROW_ON_ERROR);
}
