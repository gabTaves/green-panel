<?php

declare(strict_types=1);

namespace Cms;

/**
 * Prévia: o site mostrado com os rascunhos, dentro do painel.
 *
 * O painel abre a página com ?previa=<código>, e a página chama Previa::ligar($_GET['previa'] ?? '').
 * O código é assinado e vence, porque a página do site não enxerga o login do painel.
 *
 * Para o painel destacar o que a pessoa está editando, a página marca os elementos com Previa::marca().
 */
final class Previa
{
    private const VALIDADE = 7200; // segundos

    private static bool $ativa = false;

    public static function codigo(): string
    {
        $ate = (string) (time() + self::VALIDADE);

        return $ate . '-' . self::assinar($ate);
    }

    public static function ligar(string $codigo): bool
    {
        [$ate, $assinatura] = explode('-', $codigo, 2) + [1 => ''];
        $dentroDoPrazo = ctype_digit($ate) && (int) $ate > time();
        self::$ativa = $dentroDoPrazo && hash_equals(self::assinar($ate), $assinatura);
        if (self::$ativa && !headers_sent()) {
            header('Cache-Control: no-store');
            header('X-Robots-Tag: noindex, nofollow');
            header('Referrer-Policy: same-origin');
        }

        return self::$ativa;
    }

    public static function ativa(): bool
    {
        return self::$ativa;
    }

    /**
     * O atributo que diz ao painel quais campos aparecem neste elemento. Fora da prévia, vem vazio.
     *
     *   <h2<?= Cms\Previa::marca('agenda', 'titulo', $evento['id']) ?>>
     *
     * @param string $campos um ou mais, separados por espaço
     * @param int|string|null $item o número do item, quando o módulo tem vários
     */
    public static function marca(string $modulo, string $campos, int|string|null $item = null): string
    {
        if (!self::$ativa) {
            return '';
        }
        $fim = $item === null ? '' : ".$item";
        $marcas = array_map(static fn (string $campo): string => "$modulo.$campo$fim", explode(' ', $campos));

        return ' data-cms-campo="' . e(implode(' ', $marcas)) . '"';
    }

    private static function assinar(string $ate): string
    {
        $arquivo = Config::raiz('dados/chave-previa.txt');
        if (!is_file($arquivo)) {
            file_put_contents($arquivo, bin2hex(random_bytes(32)), LOCK_EX);
        }

        return hash_hmac('sha256', $ate, (string) file_get_contents($arquivo));
    }
}
