<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Models\User;
use App\Requests\LoginRequest;

/**
 * Autenticação da API (Decisão #4): login retorna um token JWT.
 */
final class AuthController
{
    public function login(Request $request): void
    {
        $data = LoginRequest::validate($request->all());

        $user = User::findByEmail(trim((string) $data['email']));

        if (!$user || !password_verify((string) $data['senha'], $user['senha_hash'])) {
            Response::error('E-mail ou senha inválidos.', 401);
        }

        $token = Auth::issueToken($user);

        Response::json([
            'token' => $token,
            'user'  => [
                'id'     => (int) $user['id'],
                'nome'   => $user['nome'],
                'email'  => $user['email'],
                'perfil' => $user['perfil'],
            ],
        ], 200);
    }

    /**
     * Retorna o usuário autenticado (valida o token).
     */
    public function me(Request $request): void
    {
        $user = Auth::requireLogin($request);
        Response::json(['user' => $user], 200);
    }
}
