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
        session_name('cms');
        session_set_cookie_params([
            'path' => rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/',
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
        $valida = $usuario && $usuario['ativo'] && (int) $usuario['sessao'] === $_SESSION['sessao']
            && time() - $_SESSION['uso'] < self::PARADA && time() - $_SESSION['inicio'] < self::MAXIMA;
        if (!$valida) {
            self::sair();
            self::avisar('Seu acesso expirou. Entre de novo.', false);

            return;
        }
        $_SESSION['uso'] = time();
        self::$usuario = $usuario;
    }

    /** @param array<string, mixed> $usuario */
    public static function entrar(array $usuario): void
    {
        self::sair(); // número de sessão novo: um número conhecido antes do login não serve
        $_SESSION = ['id' => (int) $usuario['id'], 'sessao' => (int) $usuario['sessao'], 'inicio' => time(), 'uso' => time()];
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
        $enviado = $_POST['token'] ?? '';

        return is_string($enviado) && isset($_SESSION['token']) && hash_equals($_SESSION['token'], $enviado);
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
        return ($_SERVER['HTTPS'] ?? 'off') !== 'off' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    }
}
