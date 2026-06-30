<?php
/**
 * Configuração central da aplicação (lê variáveis de ambiente).
 */

declare(strict_types=1);

if (!function_exists('env')) {
    function env(string $key, $default = null)
    {
        $value = getenv($key);
        return $value === false ? $default : $value;
    }
}

return [
    'db' => [
        'host'     => env('DB_HOST', 'db'),
        'port'     => env('DB_PORT', '5432'),
        'name'     => env('DB_NAME', 'fiesc'),
        'user'     => env('DB_USER', 'fiesc'),
        'password' => env('DB_PASSWORD', 'fiesc'),
    ],
    'app' => [
        'env'          => env('APP_ENV', 'local'),
        // Segredo para assinar os tokens JWT
        'jwt_secret'   => env('JWT_SECRET', 'troque-este-segredo-em-producao'),
        // Origem do frontend autorizada a consumir a API (CORS)
        'cors_origin'  => env('CORS_ORIGIN', '*'),
    ],
];
