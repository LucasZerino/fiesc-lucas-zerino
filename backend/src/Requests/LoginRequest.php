<?php

declare(strict_types=1);

namespace App\Requests;

use App\Core\Validator;

/**
 * Entrada do login (POST /api/login).
 */
final class LoginRequest extends FormRequest
{
    protected function rules(Validator $v): Validator
    {
        return $v
            ->required('email', 'E-mail')
            ->required('senha', 'Senha');
    }

    protected function message(): string
    {
        return 'Informe e-mail e senha.';
    }
}
