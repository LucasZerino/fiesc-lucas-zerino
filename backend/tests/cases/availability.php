<?php

declare(strict_types=1);

require_once __DIR__ . '/../helpers.php';

/**
 * Disponibilidade / expediente do atendente (RQF 2.2) - apenas admin.
 */
function test_availability(array $ctx): void
{
    $ADMIN = $ctx['admin'];
    $ANA = $ctx['ana'];
    $anaId = $ctx['anaId'];

    section('Disponibilidade (RQF 2.2)');

    checkStatus('GET /api/availability sem token -> 401', http('GET', '/api/availability?atendente=' . $anaId), 401);
    checkStatus('GET /api/availability como atendente -> 403', http('GET', '/api/availability?atendente=' . $anaId, $ANA), 403);
    checkStatus('GET /api/availability admin sem atendente -> 400', http('GET', '/api/availability', $ADMIN), 400);
    checkStatus('GET /api/availability admin -> 200', http('GET', '/api/availability?atendente=' . $anaId, $ADMIN), 200);

    checkStatus('POST /api/availability como atendente -> 403',
        http('POST', '/api/availability', $ANA, ['atendente_id' => $anaId, 'dia_semana' => '6', 'hora_inicial' => '08:00', 'hora_final' => '09:00', 'ativo' => true]), 403);
    checkStatus('POST /api/availability hora final <= inicial -> 400',
        http('POST', '/api/availability', $ADMIN, ['atendente_id' => $anaId, 'dia_semana' => '6', 'hora_inicial' => '10:00', 'hora_final' => '09:00', 'ativo' => true]), 400);
    checkStatus('POST /api/availability campos faltando -> 400',
        http('POST', '/api/availability', $ADMIN, ['atendente_id' => $anaId]), 400);
    checkStatus('POST /api/availability válido -> 201',
        http('POST', '/api/availability', $ADMIN, ['atendente_id' => $anaId, 'dia_semana' => '6', 'hora_inicial' => '08:00', 'hora_final' => '12:00', 'ativo' => true]), 201);
}

if (is_entrypoint(__FILE__)) {
    echo 'Testando API em: ' . BASE_URL . "\n";
    test_availability(auth_context());
    exit(summary());
}
