<?php
declare(strict_types=1);

namespace App\Core;

/** Sessão segura (RNF04): HttpOnly, Secure em HTTPS, SameSite=Lax, expiração por inatividade. */
final class Session
{
    public const INATIVIDADE_PADRAO_MIN = 30;

    public static function iniciar(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('linha30_sessao');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $https,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    /** Novo ID de sessão no login, contra fixação de sessão. */
    public static function renovarId(): void
    {
        session_regenerate_id(true);
    }

    public static function destruir(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $p['path'],
                'secure'   => $p['secure'],
                'httponly' => $p['httponly'],
                'samesite' => $p['samesite'] ?: 'Lax',
            ]);
        }
        session_destroy();
    }

    public static function flash(string $chave, ?string $mensagem = null): ?string
    {
        if ($mensagem !== null) {
            $_SESSION['_flash'][$chave] = $mensagem;
            return null;
        }
        $m = $_SESSION['_flash'][$chave] ?? null;
        unset($_SESSION['_flash'][$chave]);
        return $m;
    }
}
