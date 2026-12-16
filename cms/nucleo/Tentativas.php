<?php

declare(strict_types=1);

namespace Cms;

/** Limite de tentativas. O banco conta num só comando: pedidos simultâneos não passam do limite. */
final class Tentativas
{
    /**
     * Conta uma tentativa em cada chave. Devolve false se alguma já passou do limite.
     *
     * @param list<string> $chaves
     */
    public static function permitir(array $chaves, int $maximo = 5, int $segundos = 900): bool
    {
        Banco::apagar('cms_tentativas', ['ate <' => agora()]);
        $livre = true;
        foreach ($chaves as $chave) {
            $chave = self::chave($chave);
            Banco::inserir('cms_tentativas', ['chave' => $chave, 'erros' => 0, 'ate' => agora($segundos)], true);
            // Depois de bloqueado não conta mais, senão insistir esticaria o bloqueio para sempre
            Banco::executar(
                'UPDATE cms_tentativas SET erros = erros + 1, ate = ? WHERE chave = ? AND erros <= ?',
                [agora($segundos), $chave, $maximo]
            );
            $tentativa = Banco::um('cms_tentativas', ['chave' => $chave]);
            if (($tentativa['erros'] ?? 0) > $maximo) {
                $livre = false;
            }
        }

        return $livre;
    }

    /** @param list<string> $chaves */
    public static function limpar(array $chaves): void
    {
        foreach ($chaves as $chave) {
            Banco::apagar('cms_tentativas', ['chave' => self::chave($chave)]);
        }
    }

    /** IP de quem acessa. Em IPv6 vale a rede (/64), porque cada pessoa tem milhões de endereços. */
    public static function ip(): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $bytes = @inet_pton($ip);

        return $bytes !== false && strlen($bytes) === 16 ? bin2hex(substr($bytes, 0, 8)) : $ip;
    }

    private static function chave(string $chave): string
    {
        return hash('sha256', $chave);
    }
}
