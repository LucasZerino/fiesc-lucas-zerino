<?php

declare(strict_types=1);

/**
 * Mini-framework de testes (sem dependências externas).
 * Cliente HTTP via streams + asserções simples com contagem de PASS/FAIL.
 *
 * Os testes ficam em `tests/cases/<grupo>.php` (cada um expõe `test_<grupo>($ctx)`)
 * e são orquestrados por `tests/api_test.php`. Cada caso também roda sozinho, ex.:
 *   docker compose exec backend php tests/cases/users.php
 */

// URL base da API. Dentro do container, o Apache responde em localhost:80.
// Pode ser sobrescrita: API_TEST_URL=http://localhost:8000 php tests/api_test.php
define('BASE_URL', getenv('API_TEST_URL') ?: 'http://localhost');

$GLOBALS['__tests'] = ['pass' => 0, 'fail' => 0, 'fails' => []];

/**
 * Executa uma requisição HTTP e retorna ['status' => int, 'body' => array|null].
 */
function http(string $method, string $path, ?string $token = null, ?array $body = null): array
{
    $headers = ['Accept: application/json'];
    if ($token !== null) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }

    $opts = ['http' => [
        'method'        => $method,
        'ignore_errors' => true, // permite ler o corpo mesmo em 4xx/5xx
        'timeout'       => 10,
    ]];
    if ($body !== null) {
        $headers[] = 'Content-Type: application/json';
        $opts['http']['content'] = json_encode($body, JSON_UNESCAPED_UNICODE);
    }
    $opts['http']['header'] = implode("\r\n", $headers);

    $raw = @file_get_contents(BASE_URL . $path, false, stream_context_create($opts));

    $status = 0;
    if (isset($http_response_header[0]) && preg_match('#\s(\d{3})\s#', $http_response_header[0], $m)) {
        $status = (int) $m[1];
    }

    return [
        'status' => $status,
        'body'   => is_string($raw) ? json_decode($raw, true) : null,
    ];
}

/**
 * Atalho de login.
 */
function login(string $email, string $senha): array
{
    return http('POST', '/api/login', null, ['email' => $email, 'senha' => $senha]);
}

/**
 * Contexto compartilhado entre os conjuntos de testes: autentica admin e
 * atendente (Ana) e devolve seus tokens + dados úteis.
 *
 * @return array{admin:?string, ana:?string, anaId:int, anaNome:string}
 */
function auth_context(): array
{
    $admin = login('admin@empresa.com', 'senha123');
    $ana   = login('ana@empresa.com', 'senha123');

    return [
        'admin'   => $admin['body']['token'] ?? null,
        'ana'     => $ana['body']['token'] ?? null,
        'anaId'   => (int) ($ana['body']['user']['id'] ?? 0),
        'anaNome' => $ana['body']['user']['nome'] ?? 'Ana',
    ];
}

/**
 * Indica se o arquivo informado é o script chamado diretamente na linha de
 * comando (usado para permitir rodar cada caso de teste isoladamente).
 */
function is_entrypoint(string $file): bool
{
    return isset($GLOBALS['argv'][0]) && realpath($GLOBALS['argv'][0]) === realpath($file);
}

/**
 * Asserção genérica.
 */
function check(string $name, bool $condition, string $detail = ''): void
{
    if ($condition) {
        $GLOBALS['__tests']['pass']++;
        echo "  [PASS] $name\n";
    } else {
        $GLOBALS['__tests']['fail']++;
        $GLOBALS['__tests']['fails'][] = $name;
        echo "  [FAIL] $name" . ($detail !== '' ? "  -> $detail" : '') . "\n";
    }
}

/**
 * Atalho: verifica o status HTTP de uma resposta.
 */
function checkStatus(string $name, array $res, int $expected): void
{
    check($name, $res['status'] === $expected, "esperado $expected, obtido {$res['status']}");
}

function section(string $title): void
{
    echo "\n== $title ==\n";
}

/**
 * Imprime o resumo e devolve o código de saída (0 = tudo ok).
 */
function summary(): int
{
    $t = $GLOBALS['__tests'];
    echo "\n--------------------------------------------\n";
    echo "Resultado: {$t['pass']} passaram, {$t['fail']} falharam\n";
    if ($t['fail'] > 0) {
        echo "Falhas:\n";
        foreach ($t['fails'] as $f) {
            echo "  - $f\n";
        }
        return 1;
    }
    echo "Todos os testes passaram.\n";
    return 0;
}
