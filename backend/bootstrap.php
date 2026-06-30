<?php
/**
 * Bootstrap da aplicação.
 * - Autoloader PSR-4 manual (mapeia App\ -> src/), dispensando o Composer.
 * - Carrega variáveis de ambiente do arquivo .env.
 */

declare(strict_types=1);

define('BASE_PATH', __DIR__);

// Fuso horário da aplicação: todas as datas/horas são interpretadas e
// calculadas no horário de Brasília (entradas e saídas).
date_default_timezone_set('America/Sao_Paulo');

// ---------------------------------------------------------------------
// Autoloader PSR-4 simples para o namespace App\
// ---------------------------------------------------------------------
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    $baseDir = BASE_PATH . '/src/';

    if (strncmp($prefix, $class, strlen($prefix)) !== 0) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file = $baseDir . str_replace('\\', '/', $relative) . '.php';

    if (is_file($file)) {
        require $file;
    }
});

// ---------------------------------------------------------------------
// Carrega o .env para getenv()/$_ENV
// ---------------------------------------------------------------------
$envFile = BASE_PATH . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if (getenv($key) === false) {
            putenv("$key=$value");
            $_ENV[$key] = $value;
        }
    }
}
