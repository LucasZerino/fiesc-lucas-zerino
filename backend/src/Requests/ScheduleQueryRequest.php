<?php

declare(strict_types=1);

namespace App\Requests;

use App\Core\Validator;

/**
 * Entrada da consulta de horários disponíveis (RQF 2.3 - GET /api/schedule/available).
 */
final class ScheduleQueryRequest extends FormRequest
{
    protected function rules(Validator $v): Validator
    {
        return $v
            ->required('atendente', 'Atendente')
            ->required('data', 'Data')
            ->date('data', 'Data');
    }

    protected function message(): string
    {
        return 'Selecione o atendente e a data.';
    }
}
