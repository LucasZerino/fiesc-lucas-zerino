<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Entidade e acesso a dados de usuários (RQF1).
 */
final class User
{
    public const PERFIL_ADMIN     = 'administrador';
    public const PERFIL_ATENDENTE = 'atendente';

    public static function perfis(): array
    {
        return [self::PERFIL_ADMIN, self::PERFIL_ATENDENTE];
    }

    private static function db(): PDO
    {
        return Database::connection();
    }

    /**
     * Lista paginada de usuários (mesma lista para todos os perfis - RQF 1.1).
     * Ordena por nome (e id como desempate, para paginação estável).
     */
    public static function paginate(int $limit, int $offset): array
    {
        $stmt = self::db()->prepare(
            'SELECT id, nome, email, perfil, created_at
             FROM users ORDER BY nome, id LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Total de usuários cadastrados (para o cálculo de páginas).
     */
    public static function count(): int
    {
        return (int) self::db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }

    /**
     * Quantidade de administradores (para proteger o último admin na edição).
     */
    public static function countAdmins(): int
    {
        $stmt = self::db()->prepare('SELECT COUNT(*) FROM users WHERE perfil = :p');
        $stmt->execute([':p' => self::PERFIL_ADMIN]);
        return (int) $stmt->fetchColumn();
    }

    public static function find(int $id): ?array
    {
        $stmt = self::db()->prepare(
            'SELECT id, nome, email, perfil FROM users WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public static function findByEmail(string $email): ?array
    {
        $stmt = self::db()->prepare('SELECT * FROM users WHERE email = :email');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    /**
     * Retorna apenas atendentes (para os selects de disponibilidade/agenda).
     */
    public static function atendentes(): array
    {
        $stmt = self::db()->prepare(
            'SELECT id, nome FROM users WHERE perfil = :p ORDER BY nome'
        );
        $stmt->execute([':p' => self::PERFIL_ATENDENTE]);
        return $stmt->fetchAll();
    }

    public static function emailExists(string $email): bool
    {
        $stmt = self::db()->prepare('SELECT 1 FROM users WHERE email = :email');
        $stmt->execute([':email' => $email]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Indica se o id corresponde a um usuário existente com perfil atendente
     * (regra de negócio reutilizada por disponibilidade e agenda).
     */
    public static function isAtendente(int $id): bool
    {
        $user = self::find($id);
        return $user !== null && $user['perfil'] === self::PERFIL_ATENDENTE;
    }

    public static function create(array $data): int
    {
        $stmt = self::db()->prepare(
            'INSERT INTO users (nome, email, senha_hash, perfil)
             VALUES (:nome, :email, :senha, :perfil) RETURNING id'
        );
        $stmt->execute([
            ':nome'   => $data['nome'],
            ':email'  => $data['email'],
            ':senha'  => password_hash($data['senha'], PASSWORD_BCRYPT),
            ':perfil' => $data['perfil'],
        ]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Atualiza nome e perfil (e-mail e senha não são editáveis - RQF 1.3).
     */
    public static function update(int $id, array $data): void
    {
        $stmt = self::db()->prepare(
            'UPDATE users SET nome = :nome, perfil = :perfil, updated_at = NOW()
             WHERE id = :id'
        );
        $stmt->execute([
            ':nome'   => $data['nome'],
            ':perfil' => $data['perfil'],
            ':id'     => $id,
        ]);
    }

    public static function delete(int $id): void
    {
        $stmt = self::db()->prepare('DELETE FROM users WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
