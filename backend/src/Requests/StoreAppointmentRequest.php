<?php

declare(strict_types=1);

namespace App\Requests;

use App\Core\Validator;

/**
 * Entrada da criação de agendamento (RQF 2.3 - POST /api/appointments).
 *
 * O cliente informa apenas o INÍCIO do horário (alinhado à grade da agenda);
 * o fim é derivado no AppointmentService a partir da duração do atendente.
 * As regras de negócio (atendente válido, slot existente e livre) ficam no Service.
 */
final class StoreAppointmentRequest extends FormRequest
{
    protected function rules(Validator $v): Validator
    {
        return $v
            ->required('atendente_id', 'Atendente')
            ->required('cliente_nome', 'Cliente')
            ->required('data', 'Data')
            ->date('data', 'Data')
            ->required('hora_inicial', 'Horário');
    }
}
