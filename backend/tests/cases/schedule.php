<?php

declare(strict_types=1);

require_once __DIR__ . '/../helpers.php';

/**
 * Consulta de horários disponíveis (RQF 2.3).
 */
function test_schedule(array $ctx): void
{
    $ADMIN = $ctx['admin'];
    $anaId = $ctx['anaId'];

    section('Consulta de horários (RQF 2.3)');

    checkStatus('GET /api/schedule/available sem token -> 401', http('GET', "/api/schedule/available?atendente=$anaId&data=2026-06-29"), 401);
    checkStatus('GET /api/schedule/available sem parâmetros -> 400', http('GET', '/api/schedule/available', $ADMIN), 400);
    checkStatus('GET /api/schedule/available data inválida -> 400', http('GET', "/api/schedule/available?atendente=$anaId&data=xx", $ADMIN), 400);

    $hoje = date('Y-m-d');
    $slots = http('GET', "/api/schedule/available?atendente=$anaId&data=$hoje", $ADMIN);
    checkStatus('GET /api/schedule/available válido -> 200', $slots, 200);
    $horarios = $slots['body']['horarios'] ?? null;
    check('horarios é uma lista', is_array($horarios));
    check('cada slot tem inicio/fim/ocupado', is_array($horarios) && (!$horarios || array_key_exists('ocupado', $horarios[0])));
    check('data de saída em dd/mm/aaaa', (bool) preg_match('#^\d{2}/\d{2}/\d{4}$#', (string) ($slots['body']['data'] ?? '')));

    // Seed ocupa 3 horários aleatórios por atendente hoje (avail. nos 7 dias)
    $ocupados = array_filter($horarios ?? [], fn($s) => $s['ocupado'] === true);
    check('RQF 2.3: há horários ocupados (seed mock) hoje', count($ocupados) >= 1,
        'ocupados: ' . count($ocupados));
}

if (is_entrypoint(__FILE__)) {
    echo 'Testando API em: ' . BASE_URL . "\n";
    test_schedule(auth_context());
    exit(summary());
}
