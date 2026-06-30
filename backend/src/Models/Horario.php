<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Catálogo global de horários (slots) - RQF 2.3 / Decisão #2.
 * Cada linha é um slot reservável (ex.: 08:00-09:00), cadastrado uma única vez
 * e reutilizado por todos os atendentes (não se duplica por atendente/dia).
 * Gerenciado pelo administrador via API (sem tela no front).
 */
final class Horario
{
    private static function db(): PDO
    {
        return Database::connection();
    }

    /**
     * Slots ativos do catálogo, ordenados pelo horário inicial.
     *
     * @return array<int, array{hora_inicial:string, hora_final:string}>
     */
    public static function ativos(): array
    {
        $stmt = self::db()->query(
            'SELECT hora_inicial, hora_final FROM horarios WHERE ativo = TRUE ORDER BY hora_inicial'
        );
        return $stmt->fetchAll();
    }

    /**
     * Todos os slots (inclusive inativos) para gestão.
     */
    public static function all(): array
    {
        $stmt = self::db()->query(
            'SELECT id, hora_inicial, hora_final, ativo FROM horarios ORDER BY hora_inicial'
        );
        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = self::db()->prepare(
            'SELECT id, hora_inicial, hora_final, ativo FROM horarios WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Indica se [ini, fim) se sobrepõe a algum slot do catálogo (exceto $ignoreId).
     * Sobreposição: hora_inicial < :fim AND :ini < hora_final.
     */
    public static function overlaps(string $ini, string $fim, ?int $ignoreId = null): bool
    {
        $sql = 'SELECT 1 FROM horarios WHERE hora_inicial < :fim AND :ini < hora_final';
        $params = [':fim' => $fim, ':ini' => $ini];
        if ($ignoreId !== null) {
            $sql .= ' AND id <> :id';
            $params[':id'] = $ignoreId;
        }
        $stmt = self::db()->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    public static function create(array $data): int
    {
        $stmt = self::db()->prepare(
            'INSERT INTO horarios (hora_inicial, hora_final, ativo)
             VALUES (:ini, :fim, :ativo) RETURNING id'
        );
        $stmt->execute([
            ':ini'   => $data['hora_inicial'],
            ':fim'   => $data['hora_final'],
            ':ativo' => $data['ativo'] ? 'true' : 'false',
        ]);
        return (int) $stmt->fetchColumn();
    }

    public static function update(int $id, array $data): void
    {
        $stmt = self::db()->prepare(
            'UPDATE horarios SET hora_inicial = :ini, hora_final = :fim, ativo = :ativo WHERE id = :id'
        );
        $stmt->execute([
            ':ini'   => $data['hora_inicial'],
            ':fim'   => $data['hora_final'],
            ':ativo' => $data['ativo'] ? 'true' : 'false',
            ':id'    => $id,
        ]);
    }

    public static function delete(int $id): void
    {
        $stmt = self::db()->prepare('DELETE FROM horarios WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
