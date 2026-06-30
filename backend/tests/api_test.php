<?php

declare(strict_types=1);

/**
 * Runner dos testes de integração da API.
 * Orquestra os conjuntos em `tests/cases/*.php` (auth, users, availability,
 * schedule, appointments, horarios) e imprime o resumo.
 *
 * Pré-requisito: a stack no ar (docker compose up -d) e o banco com o seed
 * (admin@empresa.com, ana@empresa.com / senha123).
 *
 * Rodar tudo:        docker compose exec backend php tests/api_test.php
 * Rodar um conjunto: docker compose exec backend php tests/cases/users.php
 */

require __DIR__ . '/helpers.php';

echo 'Testando API em: ' . BASE_URL . "\n";

$casos = ['auth', 'users', 'availability', 'schedule', 'appointments', 'horarios'];
foreach ($casos as $caso) {
    require __DIR__ . "/cases/$caso.php";
}

// Autentica uma vez e compartilha o contexto entre os conjuntos.
$ctx = auth_context();

foreach ($casos as $caso) {
    ('test_' . $caso)($ctx);
}

section('Rota inexistente');
checkStatus('GET /api/naoexiste -> 404', http('GET', '/api/naoexiste', $ctx['admin']), 404);

exit(summary());
