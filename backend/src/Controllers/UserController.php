<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Models\User;
use App\Requests\StoreUserRequest;
use App\Requests\UpdateUserRequest;
use App\Services\UserService;

/**
 * Módulo de Usuários (RQF1): listagem, inserção, edição e exclusão.
 * As permissões por perfil são aplicadas via Auth.
 */
final class UserController
{
    private UserService $service;

    public function __construct()
    {
        $this->service = new UserService();
    }

    /**
     * RQF 1.1 - Listagem paginada (mesma lista para todos os perfis autenticados).
     * Máximo de 10 registros por página.
     */
    public function index(Request $request): void
    {
        Auth::requireLogin($request);

        $perPage = 10; // máximo por página (RQF 1.1)
        $page = max(1, (int) $request->query('page', 1));
        $total = User::count();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        Response::json([
            'users'      => User::paginate($perPage, $offset),
            'pagination' => [
                'page'        => $page,
                'per_page'    => $perPage,
                'total'       => $total,
                'total_pages' => $totalPages,
            ],
        ], 200);
    }

    public function show(Request $request, array $params): void
    {
        Auth::requireLogin($request);
        $user = User::find((int) $params['id']);
        if (!$user) {
            Response::error('Usuário não encontrado.', 404);
        }
        Response::json(['user' => $user], 200);
    }

    /**
     * RQF 1.2 - Inserção (apenas administrador).
     */
    public function store(Request $request): void
    {
        Auth::requireAdmin($request);

        $data = StoreUserRequest::validate($request->all());
        $id = $this->service->create($data);

        Response::json(['id' => $id, 'message' => 'Usuário criado com sucesso.'], 201);
    }

    /**
     * RQF 1.3 - Edição (admin edita qualquer; atendente só o próprio).
     * E-mail e senha não são editáveis.
     */
    public function update(Request $request, array $params): void
    {
        $id = (int) $params['id'];
        $current = Auth::requireSelfOrAdmin($request, $id);

        $user = User::find($id);
        if (!$user) {
            Response::error('Usuário não encontrado.', 404);
        }

        $data = UpdateUserRequest::validate($request->all());
        $this->service->update($id, $current, $user, $data);

        Response::json(['message' => 'Usuário atualizado com sucesso.'], 200);
    }

    /**
     * RQF 1.1 - Exclusão (apenas administrador).
     */
    public function destroy(Request $request, array $params): void
    {
        Auth::requireAdmin($request);
        $id = (int) $params['id'];

        $user = User::find($id);
        if (!$user) {
            Response::error('Usuário não encontrado.', 404);
        }

        User::delete($id);
        Response::json(['message' => 'Usuário removido com sucesso.'], 200);
    }

    /**
     * Lista de atendentes (apoio aos selects do frontend).
     */
    public function atendentes(Request $request): void
    {
        Auth::requireLogin($request);
        Response::json(['atendentes' => User::atendentes()], 200);
    }
}
