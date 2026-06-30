<?php

declare(strict_types=1);

namespace App\Requests;

use App\Core\Validator;
use App\Models\Availability;

/**
 * Entrada do cadastro de disponibilidade (RQF 2.2 - POST /api/availability).
 * Valida formato/obrigatoriedade e a regra de campo hora_final > hora_inicial.
 * A existência/validade do atendente é regra de negócio (verificada no controller/Model).
 */
final class StoreAvailabilityRequest extends FormRequest
{
    protected function rules(Validator $v): Validator
    {
        $diasValidos = array_map('strval', array_keys(Availability::DIAS_SEMANA));

        $v->required('atendente_id', 'Atendente')
            ->required('dia_semana', 'Dia da Semana')
            ->required('hora_inicial', 'Hora Inicial')
            ->required('hora_final', 'Hora Final')
            ->required('ativo', 'Ativo?')
            ->in('dia_semana', $diasValidos, 'Dia da Semana');

        return $v->rule(
            $this->horaFinalMaior($v),
            'hora_final',
            'A hora final deve ser maior que a hora inicial.'
        );
    }

    /**
     * Só compara quando ambas as horas foram informadas (senão o "required"
     * já cobre o erro e não devemos sobrepor a mensagem).
     */
    private function horaFinalMaior(Validator $v): bool
    {
        $ini = (string) $v->raw('hora_inicial');
        $fim = (string) $v->raw('hora_final');
        if ($ini === '' || $fim === '') {
            return true;
        }
        return $fim > $ini;
    }
}
