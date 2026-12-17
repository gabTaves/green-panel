<?php

declare(strict_types=1);

namespace Cms;

/** Acesso ao painel: cookie protegido, saída por inatividade, token dos formulários e avisos. */
final class Sessao
{
    private const PARADA = 7200; // 2 horas sem uso
    private const MAXIMA = 43200; // 12 horas, mesmo em uso

    /** @var array<string, mixed>|null */
    private static ?array $usuario = null;

    public static function iniciar(): void
    {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', (string) self::MAXIMA);
        $pastaDoPainel = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
        session_name('cms');
        session_set_cookie_params([
            'path' => $pastaDoPainel . '/',
            'secure' => self::https(),
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();

        self::$usuario = null;
        if (!isset($_SESSION['id'])) {
            return;
        }
        $usuario = Banco::um('cms_usuarios', ['id' => $_SESSION['id']]);
        if (!$usuario || !self::vale($usuario)) {
            self::sair();
            self::avisar(t('erro.sessao'), false);

            return;
        }
        $_SESSION['uso'] = time();
        self::$usuario = $usuario;
    }

    /** @param array<string, mixed> $usuario */
    public static function entrar(array $usuario): void
    {
        self::sair(); // número de sessão novo: um número conhecido antes do login não serve
        $_SESSION = [
            'id' => (int) $usuario['id'],
            'sessao' => (int) $usuario['sessao'],
            'inicio' => time(),
            'uso' => time(),
        ];
        self::$usuario = $usuario;
    }

    public static function sair(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
        self::$usuario = null;
    }

    /** @return array<string, mixed>|null */
    public static function usuario(): ?array
    {
        return self::$usuario;
    }

    public static function administrador(): bool
    {
        return (self::$usuario['papel'] ?? '') === 'administrador';
    }

    public static function token(): string
    {
        return $_SESSION['token'] ??= bin2hex(random_bytes(32));
    }

    public static function confereToken(): bool
    {
        $enviado = textoOuVazio($_POST['token'] ?? '');

        return isset($_SESSION['token']) && hash_equals($_SESSION['token'], $enviado);
    }

    /** Guarda um aviso para a próxima tela. */
    public static function avisar(string $mensagem, bool $certo = true): void
    {
        $_SESSION['aviso'] = [$mensagem, $certo];
    }

    /** @return array{string, bool}|null */
    public static function pegarAviso(): ?array
    {
        $aviso = $_SESSION['aviso'] ?? null;
        unset($_SESSION['aviso']);

        return $aviso;
    }

    public static function https(): bool
    {
        $direto = ($_SERVER['HTTPS'] ?? 'off') !== 'off';
        $porIntermediario = ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'; // Cloudflare e parecidos

        return $direto || $porIntermediario;
    }

    /**
     * Diz se o acesso aberto continua valendo: usuário ativo, mesma senha e dentro do tempo.
     *
     * @param array<string, mixed> $usuario
     */
    private static function vale(array $usuario): bool
    {
        $mesmaSenha = (int) $usuario['sessao'] === $_SESSION['sessao']; // o número muda quando a senha é trocada
        $usouHaPouco = time() - $_SESSION['uso'] < self::PARADA;
        $entrouHaPouco = time() - $_SESSION['inicio'] < self::MAXIMA;

        return $usuario['ativo'] && $mesmaSenha && $usouHaPouco && $entrouHaPouco;
    }
}
