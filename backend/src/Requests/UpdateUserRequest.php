<?php

declare(strict_types=1);

namespace App\Requests;

use App\Core\Validator;
use App\Models\User;

/**
 * Entrada da edição de usuário (RQF 1.3 - PUT /api/users/{id}).
 * E-mail e senha não são editáveis, portanto não são validados aqui.
 */
final class UpdateUserRequest extends FormRequest
{
    protected function rules(Validator $v): Validator
    {
        return $v
            ->required('nome', 'Nome')
            ->required('perfil', 'Tipo de Usuário')
            ->in('perfil', User::perfis(), 'Tipo de Usuário');
    }
}
