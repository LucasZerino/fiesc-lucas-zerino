<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Cabeçalhos CORS para permitir o consumo da API pelo frontend (origem separada).
 * Responde requisições de preflight (OPTIONS) antecipadamente.
 */
final class Cors
{
    public static function apply(): void
    {
        $config = require BASE_PATH . '/config/config.php';
        $origin = (string) $config['app']['cors_origin'];

        header('Access-Control-Allow-Origin: ' . $origin);
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        header('Vary: Origin');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }
}
