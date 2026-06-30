<?php

declare(strict_types=1);

require_once __DIR__ . '/../helpers.php';

/**
 * Módulo de Usuários (RQF1): listagem + paginação, inserção, edição, exclusão.
 */
function test_users(array $ctx): void
{
    $ADMIN = $ctx['admin'];
    $ANA = $ctx['ana'];
    $anaId = $ctx['anaId'];
    $anaNome = $ctx['anaNome'];

    section('Usuários (RQF1)');

    checkStatus('GET /api/users sem token -> 401', http('GET', '/api/users'), 401);

    $lista = http('GET', '/api/users', $ADMIN);
    checkStatus('GET /api/users (admin) -> 200', $lista, 200);
    check('GET /api/users retorna lista', is_array($lista['body']['users'] ?? null));

    // Paginação (máximo 10 por página)
    $pag = $lista['body']['pagination'] ?? null;
    check('GET /api/users retorna metadados de paginação', is_array($pag));
    check('Página 1 traz no máximo 10 usuários', count($lista['body']['users'] ?? []) <= 10);
    check('Total de usuários >= 15 (seed)', (int) ($pag['total'] ?? 0) >= 15);
    $p2 = http('GET', '/api/users?page=2', $ADMIN);
    checkStatus('GET /api/users?page=2 -> 200', $p2, 200);
    check('Página 2 existe e traz usuários', count($p2['body']['users'] ?? []) > 0);

    // Descobre o id do admin a partir da lista
    $adminId = 0;
    foreach (($lista['body']['users'] ?? []) as $u) {
        if ($u['email'] === 'admin@empresa.com') { $adminId = (int) $u['id']; }
    }

    checkStatus('GET /api/users/{id} existente -> 200', http('GET', "/api/users/$adminId", $ADMIN), 200);
    checkStatus('GET /api/users/999999 inexistente -> 404', http('GET', '/api/users/999999', $ADMIN), 404);

    // Inserção (RQF 1.2)
    checkStatus('POST /api/users sem token -> 401',
        http('POST', '/api/users', null, ['nome' => 'X', 'perfil' => 'atendente', 'email' => 'a@a.com', 'senha' => '12345678', 'confirma_senha' => '12345678']), 401);
    checkStatus('POST /api/users como atendente -> 403',
        http('POST', '/api/users', $ANA, ['nome' => 'X', 'perfil' => 'atendente', 'email' => 'b@b.com', 'senha' => '12345678', 'confirma_senha' => '12345678']), 403);
    checkStatus('POST /api/users e-mail inválido -> 400',
        http('POST', '/api/users', $ADMIN, ['nome' => 'X', 'perfil' => 'atendente', 'email' => 'naoemail', 'senha' => '12345678', 'confirma_senha' => '12345678']), 400);
    checkStatus('POST /api/users e-mail duplicado -> 400',
        http('POST', '/api/users', $ADMIN, ['nome' => 'X', 'perfil' => 'atendente', 'email' => 'admin@empresa.com', 'senha' => '12345678', 'confirma_senha' => '12345678']), 400);
    checkStatus('POST /api/users senha curta -> 400',
        http('POST', '/api/users', $ADMIN, ['nome' => 'X', 'perfil' => 'atendente', 'email' => 'short@x.com', 'senha' => '123', 'confirma_senha' => '123']), 400);
    checkStatus('POST /api/users senhas divergentes -> 400',
        http('POST', '/api/users', $ADMIN, ['nome' => 'X', 'perfil' => 'atendente', 'email' => 'diff@x.com', 'senha' => '12345678', 'confirma_senha' => '99999999']), 400);

    // Criação válida (e-mail único por execução)
    $novoEmail = 'teste_' . time() . '@x.com';
    $criado = http('POST', '/api/users', $ADMIN, [
        'nome' => 'Usuário Teste', 'perfil' => 'atendente',
        'email' => $novoEmail, 'senha' => '12345678', 'confirma_senha' => '12345678',
    ]);
    checkStatus('POST /api/users válido -> 201', $criado, 201);
    $novoId = $criado['body']['id'] ?? 0;
    check('POST /api/users retorna id', $novoId > 0);

    checkStatus('GET /api/atendentes -> 200', http('GET', '/api/atendentes', $ADMIN), 200);

    // Edição (RQF 1.3)
    checkStatus('PUT /api/users/{id} como atendente em outro -> 403',
        http('PUT', "/api/users/$novoId", $ANA, ['nome' => 'Hack', 'perfil' => 'administrador']), 403);
    // Regressão do bug de rebaixamento: sem perfil deve dar 400 (não rebaixar)
    checkStatus('PUT /api/users/{id} sem perfil -> 400 (regressão)',
        http('PUT', "/api/users/$novoId", $ADMIN, ['nome' => 'Usuário Teste']), 400);
    checkStatus('PUT /api/users/{id} admin válido -> 200',
        http('PUT', "/api/users/$novoId", $ADMIN, ['nome' => 'Usuário Editado', 'perfil' => 'atendente']), 200);

    // Decisão #3: atendente não altera o próprio perfil
    $selfEdit = http('PUT', "/api/users/$anaId", $ANA, ['nome' => $anaNome, 'perfil' => 'administrador']);
    checkStatus('PUT próprio usuário (atendente) -> 200', $selfEdit, 200);
    $anaApos = http('GET', "/api/users/$anaId", $ADMIN);
    check('Decisão #3: perfil do atendente permanece "atendente"',
        ($anaApos['body']['user']['perfil'] ?? '') === 'atendente',
        'perfil ficou: ' . ($anaApos['body']['user']['perfil'] ?? '?'));

    // Proteção do último administrador: rebaixar o único admin -> 400
    checkStatus('PUT rebaixar o único administrador -> 400 (proibido)',
        http('PUT', "/api/users/$adminId", $ADMIN, ['nome' => 'Administrador', 'perfil' => 'atendente']), 400);
    $adminApos = http('GET', "/api/users/$adminId", $ADMIN);
    check('admin permanece administrador após tentativa de rebaixar',
        ($adminApos['body']['user']['perfil'] ?? '') === 'administrador');

    // Exclusão (RQF 1.1)
    checkStatus('DELETE /api/users/{id} como atendente -> 403', http('DELETE', "/api/users/$novoId", $ANA), 403);
    checkStatus('DELETE /api/users/{id} admin -> 200', http('DELETE', "/api/users/$novoId", $ADMIN), 200);
    checkStatus('DELETE /api/users/999999 inexistente -> 404', http('DELETE', '/api/users/999999', $ADMIN), 404);
}

if (is_entrypoint(__FILE__)) {
    echo 'Testando API em: ' . BASE_URL . "\n";
    test_users(auth_context());
    exit(summary());
}
