<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Acesso a dados das janelas de disponibilidade dos atendentes (RQF 2.2).
 */
final class Availability
{
    public const DIAS_SEMANA = [
        0 => 'Domingo',
        1 => 'Segunda-feira',
        2 => 'Terça-feira',
        3 => 'Quarta-feira',
        4 => 'Quinta-feira',
        5 => 'Sexta-feira',
        6 => 'Sábado',
    ];

    private static function db(): PDO
    {
        return Database::connection();
    }

    /**
     * Lista as janelas de um atendente (todas as configuradas).
     */
    public static function forAtendente(int $atendenteId): array
    {
        $stmt = self::db()->prepare(
            'SELECT id, dia_semana, hora_inicial, hora_final, ativo
             FROM disponibilidades
             WHERE atendente_id = :id
             ORDER BY dia_semana, hora_inicial'
        );
        $stmt->execute([':id' => $atendenteId]);
        return $stmt->fetchAll();
    }

    /**
     * Janelas ATIVAS de um atendente em um dia da semana (RQF 2.3).
     */
    public static function activeWindows(int $atendenteId, int $diaSemana): array
    {
        $stmt = self::db()->prepare(
            'SELECT hora_inicial, hora_final
             FROM disponibilidades
             WHERE atendente_id = :id AND dia_semana = :dia AND ativo = TRUE
             ORDER BY hora_inicial'
        );
        $stmt->execute([':id' => $atendenteId, ':dia' => $diaSemana]);
        return $stmt->fetchAll();
    }

    /**
     * Indica se já existe um expediente idêntico (atendente/dia/início/fim).
     */
    public static function exists(int $atendenteId, int $diaSemana, string $ini, string $fim): bool
    {
        $stmt = self::db()->prepare(
            'SELECT 1 FROM disponibilidades
             WHERE atendente_id = :a AND dia_semana = :d
               AND hora_inicial = :i AND hora_final = :f
             LIMIT 1'
        );
        $stmt->execute([':a' => $atendenteId, ':d' => $diaSemana, ':i' => $ini, ':f' => $fim]);
        return (bool) $stmt->fetchColumn();
    }

    public static function create(array $data): int
    {
        $stmt = self::db()->prepare(
            'INSERT INTO disponibilidades (atendente_id, dia_semana, hora_inicial, hora_final, ativo)
             VALUES (:atendente, :dia, :ini, :fim, :ativo) RETURNING id'
        );
        $stmt->execute([
            ':atendente' => $data['atendente_id'],
            ':dia'       => $data['dia_semana'],
            ':ini'       => $data['hora_inicial'],
            ':fim'       => $data['hora_final'],
            ':ativo'     => $data['ativo'] ? 'true' : 'false',
        ]);
        return (int) $stmt->fetchColumn();
    }
}
