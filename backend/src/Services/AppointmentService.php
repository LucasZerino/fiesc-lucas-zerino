<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Time;
use App\Core\ValidationException;
use App\Models\Appointment;
use App\Models\User;

/**
 * Regras de negócio do agendamento (RQF 2.3): cria uma reserva e
 * portanto OCUPA um horário, deixando-o indisponível para novas consultas.
 *
 * O agendamento é feito por (atendente, data, hora_inicial). O horário final
 * é DERIVADO do slot da grade (mesma base da consulta de disponíveis) — o
 * cliente nunca informa o fim, evitando reservas desalinhadas.
 *
 * Validações de domínio (sobre dados já validados em formato por
 * StoreAppointmentRequest):
 *   1. o atendente existe e tem o perfil atendente;
 *   2. hora_inicial corresponde a um slot válido da grade naquele dia;
 *   3. o slot não está ocupado por outro agendamento.
 */
final class AppointmentService
{
    private AvailabilityService $availability;

    public function __construct(?AvailabilityService $availability = null)
    {
        $this->availability = $availability ?? new AvailabilityService();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $atendenteId = (int) $data['atendente_id'];
        $date = (string) $data['data'];
        // Normaliza para HH:MM (aceita "08:00", "08:00:00", "8:00").
        $ini = Time::toTime(Time::toMinutes((string) $data['hora_inicial']));

        if (!User::isAtendente($atendenteId)) {
            throw new ValidationException(['atendente_id' => 'Selecione um atendente válido.']);
        }

        $slot = $this->availability->slotAt($atendenteId, $date, $ini);
        if ($slot === null) {
            throw new ValidationException(
                ['hora_inicial' => 'Selecione um horário válido da agenda do atendente.']
            );
        }

        if (Appointment::existsAt($atendenteId, $date, $slot['inicio'])) {
            throw new ValidationException(
                ['hora_inicial' => 'Este horário já está ocupado para o atendente.']
            );
        }

        return Appointment::create([
            'atendente_id' => $atendenteId,
            'cliente_nome' => trim((string) $data['cliente_nome']),
            'data'         => $date,
            'hora_inicial' => $slot['inicio'],
            'hora_final'   => $slot['fim'],
        ]);
    }
}
