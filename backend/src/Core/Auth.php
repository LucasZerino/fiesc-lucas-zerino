<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;

/**
 * Autenticação/autorização stateless via JWT (Decisão #4).
 * O token é enviado pelo frontend no header Authorization: Bearer <token>.
 * Reutilizado por todos os controllers para aplicar as regras de perfil
 * (RQF 1.1, 1.2, 1.3 e 2.2).
 */
final class Auth
{
    private static ?array $current = null;

    /**
     * Gera o token JWT para um usuário autenticado.
     */
    public static function issueToken(array $user): string
    {
        return Jwt::encode([
            'sub'    => (int) $user['id'],
            'nome'   => $user['nome'],
            'perfil' => $user['perfil'],
        ]);
    }

    /**
     * Lê e valida o token da requisição, populando o usuário atual.
     */
    private static function resolve(Request $request): ?array
    {
        if (self::$current !== null) {
            return self::$current;
        }

        $token = $request->bearerToken();
        if ($token === null) {
            return null;
        }

        $payload = Jwt::decode($token);
        if ($payload === null) {
            return null;
        }

        self::$current = [
            'id'     => (int) ($payload['sub'] ?? 0),
            'nome'   => $payload['nome'] ?? '',
            'perfil' => $payload['perfil'] ?? '',
        ];
        return self::$current;
    }

    public static function user(Request $request): ?array
    {
        return self::resolve($request);
    }

    public static function id(Request $request): ?int
    {
        $u = self::resolve($request);
        return $u ? (int) $u['id'] : null;
    }

    public static function isAdmin(Request $request): bool
    {
        $u = self::resolve($request);
        return $u !== null && $u['perfil'] === User::PERFIL_ADMIN;
    }

    /**
     * Exige usuário autenticado. Caso contrário: 401.
     */
    public static function requireLogin(Request $request): array
    {
        $u = self::resolve($request);
        if ($u === null) {
            Response::error('Não autenticado.', 401);
        }
        return $u;
    }

    /**
     * Exige perfil administrador. Caso contrário: 403.
     */
    public static function requireAdmin(Request $request): array
    {
        $u = self::requireLogin($request);
        if ($u['perfil'] !== User::PERFIL_ADMIN) {
            Response::error('Você não tem permissão para esta ação.', 403);
        }
        return $u;
    }

    /**
     * Permite admin OU o próprio usuário (RQF 1.3). Caso contrário: 403.
     */
    public static function requireSelfOrAdmin(Request $request, int $targetUserId): array
    {
        $u = self::requireLogin($request);
        if ($u['perfil'] === User::PERFIL_ADMIN || (int) $u['id'] === $targetUserId) {
            return $u;
        }
        Response::error('Você não tem permissão para esta ação.', 403);
    }
}
