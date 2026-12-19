<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    /** @param array<string, mixed> $dados */
    public static function render(string $view, array $dados = [], string $titulo = '', string $layout = 'layout'): void
    {
        $arquivo = APP_ROOT . '/app/views/' . $view . '.php';
        if (!is_file($arquivo)) {
            throw new \RuntimeException('View não encontrada: ' . $view);
        }
        extract($dados, EXTR_SKIP);
        ob_start();
        require $arquivo;
        $conteudo = (string) ob_get_clean();
        $usuario = Auth::usuario();
        $tituloPagina = $titulo;
        require APP_ROOT . '/app/views/' . $layout . '.php';
    }
}
