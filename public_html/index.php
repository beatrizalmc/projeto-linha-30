<?php
declare(strict_types=1);

// Servidor embutido do PHP (desenvolvimento): entrega arquivos estáticos direto.
if (PHP_SAPI === 'cli-server') {
    $arquivo = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($arquivo)) {
        return false;
    }
}

require dirname(__DIR__) . '/app/bootstrap.php';

try {
    $router = require APP_ROOT . '/app/rotas.php';
    $router->despachar(App\Core\Http::metodo(), (string) ($_SERVER['REQUEST_URI'] ?? '/'));
} catch (Throwable $e) {
    error_log((string) $e);
    App\Core\Http::erro(500, 'Erro inesperado', 'Algo deu errado. Tente de novo em instantes.');
}
