<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Acesso a dados dos agendamentos (RQF 2.1 - dados de cliente são mock).
 * Usado para determinar horários ocupados (RQF 2.3).
 */
final class Appointment
{
    private static function db(): PDO
    {
        return Database::connection();
    }

    /**
     * Agendamentos de um atendente em uma data específica.
     */
    public static function forAtendenteOnDate(int $atendenteId, string $date): array
    {
        $stmt = self::db()->prepare(
            'SELECT id, cliente_nome, hora_inicial, hora_final
             FROM agendamentos
             WHERE atendente_id = :id AND data = :data
             ORDER BY hora_inicial'
        );
        $stmt->execute([':id' => $atendenteId, ':data' => $date]);
        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = self::db()->prepare(
            'SELECT id, atendente_id, cliente_nome, data, hora_inicial, hora_final
             FROM agendamentos WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Cancela (remove) um agendamento, liberando o horário (RQF 2.3).
     */
    public static function delete(int $id): void
    {
        $stmt = self::db()->prepare('DELETE FROM agendamentos WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    /**
     * Indica se o slot (atendente, data, hora_inicial) já está reservado.
     * O agendamento é alinhado à grade, então a coincidência de início basta
     * (reforçada pela constraint UNIQUE uq_ag_slot no banco).
     */
    public static function existsAt(int $atendenteId, string $date, string $ini): bool
    {
        $stmt = self::db()->prepare(
            'SELECT 1 FROM agendamentos
             WHERE atendente_id = :id AND data = :data AND hora_inicial = :ini
             LIMIT 1'
        );
        $stmt->execute([
            ':id'   => $atendenteId,
            ':data' => $date,
            ':ini'  => $ini,
        ]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Cria um agendamento, ocupando o horário (RQF 2.3).
     * O nome do cliente é mock (RQF 2.1).
     */
    public static function create(array $data): int
    {
        $stmt = self::db()->prepare(
            'INSERT INTO agendamentos (atendente_id, cliente_nome, data, hora_inicial, hora_final)
             VALUES (:atendente, :cliente, :data, :ini, :fim) RETURNING id'
        );
        $stmt->execute([
            ':atendente' => $data['atendente_id'],
            ':cliente'   => $data['cliente_nome'],
            ':data'      => $data['data'],
            ':ini'       => $data['hora_inicial'],
            ':fim'       => $data['hora_final'],
        ]);
        return (int) $stmt->fetchColumn();
    }
}
