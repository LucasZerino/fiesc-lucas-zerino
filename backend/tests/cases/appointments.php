<?php

declare(strict_types=1);

require_once __DIR__ . '/../helpers.php';

/**
 * Agendamento (RQF 2.3) - ocupar um horário. Auto-contido: consulta a agenda
 * de hoje para achar um horário livre antes de agendar.
 */
function test_appointments(array $ctx): void
{
    $ADMIN = $ctx['admin'];
    $anaId = $ctx['anaId'];

    section('Agendamento (RQF 2.3)');

    $hoje = date('Y-m-d');
    $slots = http('GET', "/api/schedule/available?atendente=$anaId&data=$hoje", $ADMIN);
    $horarios = $slots['body']['horarios'] ?? [];

    $livre = null;
    foreach ($horarios as $s) {
        if (!$s['ocupado']) { $livre = $s; break; }
    }

    checkStatus('POST /api/appointments sem token -> 401',
        http('POST', '/api/appointments', null, ['atendente_id' => $anaId, 'data' => $hoje, 'hora_inicial' => '08:00', 'cliente_nome' => 'X']), 401);
    checkStatus('POST /api/appointments slot inválido (08:17) -> 400',
        http('POST', '/api/appointments', $ADMIN, ['atendente_id' => $anaId, 'data' => $hoje, 'hora_inicial' => '08:17', 'cliente_nome' => 'X']), 400);

    if ($livre === null) {
        echo "  [INFO] nenhum horário livre hoje para testar agendamento.\n";
        return;
    }

    $book = http('POST', '/api/appointments', $ADMIN,
        ['atendente_id' => $anaId, 'data' => $hoje, 'hora_inicial' => $livre['inicio'], 'cliente_nome' => 'Cliente Teste']);
    checkStatus('POST /api/appointments slot livre -> 201', $book, 201);
    $apptId = $book['body']['id'] ?? 0;

    // Reagendar o mesmo slot -> 400 (já ocupado / UNIQUE)
    checkStatus('POST /api/appointments mesmo slot -> 400',
        http('POST', '/api/appointments', $ADMIN, ['atendente_id' => $anaId, 'data' => $hoje, 'hora_inicial' => $livre['inicio'], 'cliente_nome' => 'Outro']), 400);

    // Reconsulta: o slot agora deve estar ocupado (e trazer o id do agendamento)
    $recheck = http('GET', "/api/schedule/available?atendente=$anaId&data=$hoje", $ADMIN);
    $agora = null;
    foreach ($recheck['body']['horarios'] ?? [] as $s) {
        if ($s['inicio'] === $livre['inicio']) { $agora = $s; break; }
    }
    check('Slot agendado passou a ocupado na reconsulta', $agora !== null && $agora['ocupado'] === true);
    check('Slot ocupado traz agendamento_id', $agora !== null && (int) ($agora['agendamento_id'] ?? 0) === (int) $apptId);

    // Cancelamento (DELETE /api/appointments/{id})
    checkStatus('DELETE /api/appointments sem token -> 401', http('DELETE', "/api/appointments/$apptId"), 401);
    checkStatus('DELETE /api/appointments/999999 inexistente -> 404', http('DELETE', '/api/appointments/999999', $ADMIN), 404);
    checkStatus('DELETE /api/appointments/{id} -> 200', http('DELETE', "/api/appointments/$apptId", $ADMIN), 200);

    // Reconsulta após cancelar: o slot deve voltar a livre
    $apos = http('GET', "/api/schedule/available?atendente=$anaId&data=$hoje", $ADMIN);
    $depois = null;
    foreach ($apos['body']['horarios'] ?? [] as $s) {
        if ($s['inicio'] === $livre['inicio']) { $depois = $s; break; }
    }
    check('Slot voltou a livre após cancelamento', $depois !== null && $depois['ocupado'] === false);
}

if (is_entrypoint(__FILE__)) {
    echo 'Testando API em: ' . BASE_URL . "\n";
    test_appointments(auth_context());
    exit(summary());
}
