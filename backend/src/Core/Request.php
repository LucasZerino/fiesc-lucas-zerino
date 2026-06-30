<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Encapsula os dados da requisição HTTP (método, caminho, entrada).
 */
final class Request
{
    private string $method;
    private string $path;
    private array $query;
    private array $body;

    public function __construct()
    {
        $this->method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $this->path = $this->resolvePath();
        $this->query = $_GET;
        $this->body = $this->resolveBody();
    }

    private function resolvePath(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $path = rtrim($path, '/');
        return $path === '' ? '/' : $path;
    }

    private function resolveBody(): array
    {
        if (!empty($_POST)) {
            return $_POST;
        }

        // Suporte a corpo JSON (requisições fetch)
        $raw = file_get_contents('php://input');
        if ($raw !== false && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return [];
    }

    /**
     * Permite sobrescrever o método via campo _method (PUT/DELETE em forms HTML).
     */
    public function method(): string
    {
        $override = $this->body['_method'] ?? $this->query['_method'] ?? null;
        if ($this->method === 'POST' && is_string($override)) {
            return strtoupper($override);
        }
        return strtoupper($this->method);
    }

    public function path(): string
    {
        return $this->path;
    }

    public function input(string $key, $default = null)
    {
        return $this->body[$key] ?? $this->query[$key] ?? $default;
    }

    public function all(): array
    {
        return array_merge($this->query, $this->body);
    }

    public function query(string $key, $default = null)
    {
        return $this->query[$key] ?? $default;
    }

    /**
     * Extrai o token Bearer do header Authorization.
     */
    public function bearerToken(): ?string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

        // Alguns ambientes Apache não populam HTTP_AUTHORIZATION diretamente
        if ($header === '' && function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
            $header = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        }

        if (preg_match('/Bearer\s+(.+)/i', $header, $m)) {
            return trim($m[1]);
        }
        return null;
    }
}
