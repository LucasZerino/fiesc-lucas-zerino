<?php

declare(strict_types=1);

require_once __DIR__ . '/../helpers.php';

/**
 * Catálogo de horários (Decisão #2) - gestão via API (admin).
 * Criação/edição informam apenas a hora_inicial; o fim é derivado (+1h).
 */
function test_horarios(array $ctx): void
{
    $ADMIN = $ctx['admin'];
    $ANA = $ctx['ana'];

    section('Catálogo de horários (Decisão #2)');

    checkStatus('GET /api/horarios sem token -> 401', http('GET', '/api/horarios'), 401);
    $cat = http('GET', '/api/horarios', $ADMIN);
    checkStatus('GET /api/horarios admin -> 200', $cat, 200);
    check('catálogo tem >= 9 slots (seed)', count($cat['body']['horarios'] ?? []) >= 9);

    checkStatus('POST /api/horarios como atendente -> 403',
        http('POST', '/api/horarios', $ANA, ['hora_inicial' => '18:00']), 403);
    checkStatus('POST /api/horarios hora inválida -> 400',
        http('POST', '/api/horarios', $ADMIN, ['hora_inicial' => '25:99']), 400);
    checkStatus('POST /api/horarios muito tarde (23:30) -> 400',
        http('POST', '/api/horarios', $ADMIN, ['hora_inicial' => '23:30']), 400);
    checkStatus('POST /api/horarios sobreposto -> 400',
        http('POST', '/api/horarios', $ADMIN, ['hora_inicial' => '08:30']), 400);

    $novoSlot = http('POST', '/api/horarios', $ADMIN, ['hora_inicial' => '18:00']);
    checkStatus('POST /api/horarios válido (só início) -> 201', $novoSlot, 201);
    $slotId = $novoSlot['body']['id'] ?? 0;

    // Confirma que o fim foi derivado para 19:00 (+1h)
    $catApos = http('GET', '/api/horarios', $ADMIN);
    $slot18 = null;
    foreach ($catApos['body']['horarios'] ?? [] as $h) {
        if (substr((string) $h['hora_inicial'], 0, 5) === '18:00') { $slot18 = $h; }
    }
    check('fim derivado para 19:00 (slot de 1h)', $slot18 !== null && substr((string) $slot18['hora_final'], 0, 5) === '19:00');

    checkStatus('PUT /api/horarios/{id} válido (só início) -> 200',
        http('PUT', "/api/horarios/$slotId", $ADMIN, ['hora_inicial' => '19:00', 'ativo' => true]), 200);
    checkStatus('PUT /api/horarios/{id} sobreposto -> 400',
        http('PUT', "/api/horarios/$slotId", $ADMIN, ['hora_inicial' => '08:00']), 400);
    checkStatus('DELETE /api/horarios/{id} -> 200', http('DELETE', "/api/horarios/$slotId", $ADMIN), 200);
    checkStatus('DELETE /api/horarios/999999 -> 404', http('DELETE', '/api/horarios/999999', $ADMIN), 404);
}

if (is_entrypoint(__FILE__)) {
    echo 'Testando API em: ' . BASE_URL . "\n";
    test_horarios(auth_context());
    exit(summary());
}
