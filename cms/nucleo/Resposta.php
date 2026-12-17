<?php

declare(strict_types=1);

namespace Cms;

/** O que o painel devolve ao navegador: uma tela, um redirecionamento ou dados para o JavaScript. */
final class Resposta
{
    /** Só arquivos do próprio painel: um script ou estilo colado num texto não roda. */
    private const ORIGENS_PERMITIDAS = [
        "default-src 'none'",
        "script-src 'self'",
        "style-src 'self'",
        "img-src 'self' data:",
        "font-src 'self'",
        "connect-src 'self'",
        "frame-src 'self'",
        "form-action 'self'",
        "base-uri 'none'",
        "frame-ancestors 'none'",
    ];

    public static function cabecalhos(): void
    {
        header('Content-Security-Policy: ' . implode('; ', self::ORIGENS_PERMITIDAS));
        header('X-Content-Type-Options: nosniff');
        header('X-Robots-Tag: noindex, nofollow');
        header('Referrer-Policy: no-referrer');
        header('Cache-Control: no-store');
    }

    /** @param array<string, mixed> $dados */
    public static function tela(string $tela, array $dados): void
    {
        $usuario = Sessao::usuario();
        $dados += ['tela' => $tela, 'usuario' => $usuario, 'aviso' => null];
        $moldura = ['conteudo' => parte($tela, $dados), 'menu' => $usuario ? Menu::grupos($tela) : []];

        echo parte('_base', $dados + $moldura);
    }

    /** @param array<string, string|int> $parametros */
    public static function ir(string $tela, array $parametros = []): void
    {
        header('Location: ?' . http_build_query(['p' => $tela] + $parametros), true, 303);
    }

    /** O JavaScript do painel manda json=1 quando quer dados, e não uma tela. */
    public static function pedeJson(): bool
    {
        return post('json') === '1';
    }

    /** Um arquivo para baixar, com o nome que a pessoa vai ver. */
    public static function arquivo(string $caminho, string $nome): void
    {
        @set_time_limit(0); // um arquivo grande demora mais do que o limite comum
        ignore_user_abort(true); // se a pessoa cancelar, quem chamou ainda consegue limpar
        while (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: application/octet-stream');
        header("Content-Disposition: attachment; filename=\"$nome\"");
        header('Content-Length: ' . filesize($caminho));
        readfile($caminho);
    }

    /** @param array<string, mixed> $dados */
    public static function json(int $codigo, array $dados): void
    {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($dados, JSON_THROW_ON_ERROR);
    }
}
