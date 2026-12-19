<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

$configFile = APP_ROOT . '/config/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('Configuração ausente: copie config/config.example.php para config/config.php.');
}
$GLOBALS['config'] = require $configFile;

date_default_timezone_set($GLOBALS['config']['app']['fuso'] ?? 'America/Sao_Paulo');

$dev = ($GLOBALS['config']['app']['ambiente'] ?? 'producao') === 'desenvolvimento';
ini_set('display_errors', $dev ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', APP_ROOT . '/storage/erros.log');
error_reporting(E_ALL);

spl_autoload_register(static function (string $classe): void {
    $prefixo = 'App\\';
    if (strncmp($classe, $prefixo, strlen($prefixo)) !== 0) {
        return;
    }
    $arquivo = APP_ROOT . '/app/' . str_replace('\\', '/', substr($classe, strlen($prefixo))) . '.php';
    if (is_file($arquivo)) {
        require $arquivo;
    }
});

require APP_ROOT . '/app/helpers.php';

App\Core\Session::iniciar();
App\Core\Http::cabecalhosSeguranca();
