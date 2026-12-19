<?php
declare(strict_types=1);

namespace App\Core;

final class Http
{
    /** Cabeçalhos de segurança em toda resposta (RNF05, RNF07). */
    public static function cabecalhosSeguranca(): void
    {
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");
        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: same-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    }

    /** Páginas com dados nunca vão para cache (RNF07, CA47). */
    public static function semCache(): void
    {
        header('Cache-Control: no-store, no-cache, must-revalidate, private');
        header('Pragma: no-cache');
        header('Expires: 0');
    }

    public static function redirecionar(string $caminho): never
    {
        header('Location: ' . url($caminho), true, 303);
        exit;
    }

    public static function erro(int $codigo, string $titulo, string $mensagem): never
    {
        http_response_code($codigo);
        self::semCache();
        View::render('erro/erro', ['titulo' => $titulo, 'mensagem' => $mensagem, 'codigo' => $codigo], 'Erro');
        exit;
    }

    public static function ip(): string
    {
        return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    }

    public static function metodo(): string
    {
        return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    }
}
