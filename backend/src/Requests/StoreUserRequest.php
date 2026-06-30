<?php

declare(strict_types=1);

namespace App\Requests;

use App\Core\Validator;
use App\Models\User;

/**
 * Entrada da criação de usuário (RQF 1.2 - POST /api/users).
 * Valida apenas o FORMATO; a unicidade do e-mail é regra de negócio
 * verificada no UserService.
 */
final class StoreUserRequest extends FormRequest
{
    protected function rules(Validator $v): Validator
    {
        return $v
            ->required('senha', 'Senha')
            ->required('confirma_senha', 'Confirme a Senha')
            ->required('email', 'E-mail')
            ->email('email', 'E-mail')
            ->minLength('senha', 8, 'Senha')
            ->equals('confirma_senha', 'senha', 'Confirme a Senha')
            ->in('perfil', User::perfis(), 'Tipo de Usuário');
    }
}
