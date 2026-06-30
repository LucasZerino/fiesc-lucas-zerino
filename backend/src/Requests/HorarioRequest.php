<?php

declare(strict_types=1);

namespace App\Requests;

use App\Core\Validator;

/**
 * Entrada do catálogo de horários (POST/PUT /api/horarios).
 * Informa-se apenas a HORA INICIAL; o fim é derivado (slot de 1h — Decisão #2).
 * A sobreposição com outros slots é regra de negócio (HorarioController).
 */
final class HorarioRequest extends FormRequest
{
    protected function rules(Validator $v): Validator
    {
        return $v
            ->required('hora_inicial', 'Hora Inicial')
            ->time('hora_inicial', 'Hora Inicial');
    }
}
