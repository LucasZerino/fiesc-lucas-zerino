<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Padroniza as respostas HTTP da aplicação.
 * Centraliza o uso correto dos códigos de status (RQNF2).
 */
final class Response
{
    /**
     * Resposta JSON com código HTTP (usada pelos endpoints consumidos via fetch).
     */
    public static function json($data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Resposta de erro padronizada em JSON (RQNF2/RQNF3).
     */
    public static function error(string $message, int $status = 400, array $errors = []): void
    {
        self::json([
            'message' => $message,
            'errors'  => $errors,
        ], $status);
    }

    /**
     * Redirecionamento HTTP.
     */
    public static function redirect(string $to): void
    {
        header('Location: ' . $to);
        exit;
    }

    /**
     * Define o código de status para respostas HTML.
     */
    public static function status(int $status): void
    {
        http_response_code($status);
    }
}
