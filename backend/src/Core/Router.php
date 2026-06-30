<?php

declare(strict_types=1);

namespace App\Core;

use Throwable;

/**
 * Roteador simples: mapeia (método HTTP + caminho) para um handler.
 * Suporta parâmetros nomeados na rota, ex: /users/{id}/edit.
 */
final class Router
{
    /** @var array<int, array{method:string, pattern:string, handler:callable}> */
    private array $routes = [];

    public function get(string $path, callable $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, callable $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    public function put(string $path, callable $handler): void
    {
        $this->add('PUT', $path, $handler);
    }

    public function delete(string $path, callable $handler): void
    {
        $this->add('DELETE', $path, $handler);
    }

    private function add(string $method, string $path, callable $handler): void
    {
        $this->routes[] = [
            'method'  => $method,
            'pattern' => $this->compile($path),
            'handler' => $handler,
        ];
    }

    private function compile(string $path): string
    {
        // /users/{id}/edit  ->  #^/users/(?P<id>[^/]+)/edit$#
        $regex = preg_replace('#\{([a-zA-Z_]+)\}#', '(?P<$1>[^/]+)', $path);
        return '#^' . $regex . '$#';
    }

    public function dispatch(Request $request): void
    {
        $method = $request->method();
        $path = $request->path();

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            if (preg_match($route['pattern'], $path, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                $this->run($route['handler'], $request, $params);
                return;
            }
        }

        // Nenhuma rota corresponde: 404 (RQNF2)
        $this->notFound($request);
    }

    private function run(callable $handler, Request $request, array $params): void
    {
        try {
            $handler($request, $params);
        } catch (ValidationException $e) {
            // Falha de validação (entrada ou regra de negócio) → 400 (RQNF2/RQNF3)
            Response::error($e->getMessage(), 400, $e->errors());
        } catch (Throwable $e) {
            $this->serverError($request, $e);
        }
    }

    private function notFound(Request $request): void
    {
        Response::error('Recurso não encontrado.', 404);
    }

    private function serverError(Request $request, Throwable $e): void
    {
        error_log($e->getMessage());
        Response::error('Erro interno no servidor.', 500);
    }
}
