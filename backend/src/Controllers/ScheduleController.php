<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Dates;
use App\Core\Request;
use App\Core\Response;
use App\Models\User;
use App\Requests\ScheduleQueryRequest;
use App\Services\AvailabilityService;

/**
 * RQF 2.3 - Consulta de horários disponíveis.
 * Dado um atendente e uma data, lista apenas os horários livres.
 */
final class ScheduleController
{
    public function available(Request $request): void
    {
        Auth::requireLogin($request);

        $data = ScheduleQueryRequest::validate($request->all());
        $date = (string) $data['data'];

        $atendenteId = (int) $data['atendente'];
        $atendente = User::find($atendenteId);
        if (!$atendente || $atendente['perfil'] !== User::PERFIL_ATENDENTE) {
            Response::error('Atendente não encontrado.', 404);
        }

        $slots = (new AvailabilityService())->slotsWithStatus($atendenteId, $date);

        Response::json([
            'atendente' => ['id' => (int) $atendente['id'], 'nome' => $atendente['nome']],
            'data'      => Dates::toBr($date), // saída no formato brasileiro (dd/mm/aaaa)
            'data_iso'  => $date,              // ISO para o front reusar no agendamento
            'horarios'  => $slots,
        ], 200);
    }
}
