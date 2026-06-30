<?php

declare(strict_types=1);

require_once __DIR__ . '/../helpers.php';

/**
 * Autenticação (POST /api/login, GET /api/me).
 */
function test_auth(array $ctx): void
{
    section('Autenticação (POST /api/login, GET /api/me)');

    checkStatus('login sem campos -> 400', http('POST', '/api/login', null, []), 400);
    checkStatus('login credenciais inválidas -> 401', login('x@x.com', 'errada123'), 401);

    $admin = login('admin@empresa.com', 'senha123');
    checkStatus('login admin -> 200', $admin, 200);
    check('login admin retorna token', !empty($admin['body']['token']));

    checkStatus('login atendente -> 200', login('ana@empresa.com', 'senha123'), 200);

    checkStatus('GET /api/me sem token -> 401', http('GET', '/api/me'), 401);
    $me = http('GET', '/api/me', $ctx['admin']);
    checkStatus('GET /api/me com token -> 200', $me, 200);
    check('GET /api/me retorna perfil administrador', ($me['body']['user']['perfil'] ?? '') === 'administrador');
}

if (is_entrypoint(__FILE__)) {
    echo 'Testando API em: ' . BASE_URL . "\n";
    test_auth(auth_context());
    exit(summary());
}
