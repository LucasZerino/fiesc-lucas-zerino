<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Dates;
use App\Core\Request;
use App\Core\Response;
use App\Models\Appointment;
use App\Requests\StoreAppointmentRequest;
use App\Services\AppointmentService;

/**
 * RQF 2.3 - Agendamento: cria uma reserva que ocupa um horário do atendente.
 */
final class AppointmentController
{
    private AppointmentService $service;

    public function __construct()
    {
        $this->service = new AppointmentService();
    }

    /**
     * Cria um agendamento (qualquer usuário autenticado).
     */
    public function store(Request $request): void
    {
        Auth::requireLogin($request);

        $data = StoreAppointmentRequest::validate($request->all());
        $id = $this->service->create($data);

        Response::json([
            'id'      => $id,
            'data'    => Dates::toBr((string) $data['data']), // saída dd/mm/aaaa
            'message' => 'Agendamento criado com sucesso.',
        ], 201);
    }

    /**
     * Cancela um agendamento, liberando o horário (qualquer usuário autenticado).
     */
    public function destroy(Request $request, array $params): void
    {
        Auth::requireLogin($request);
        $id = (int) $params['id'];

        if (!Appointment::find($id)) {
            Response::error('Agendamento não encontrado.', 404);
        }

        Appointment::delete($id);
        Response::json(['message' => 'Agendamento cancelado com sucesso.'], 200);
    }
}
