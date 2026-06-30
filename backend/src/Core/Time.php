<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Utilitários de horário (HH:MM) reutilizados pela agenda:
 * cálculo de slots livres (AvailabilityService) e validação de
 * agendamentos (AppointmentService).
 */
final class Time
{
    /**
     * Converte "HH:MM" em minutos desde a meia-noite.
     */
    public static function toMinutes(string $time): int
    {
        [$h, $m] = array_map('intval', explode(':', $time));
        return $h * 60 + $m;
    }

    /**
     * Converte minutos desde a meia-noite em "HH:MM".
     */
    public static function toTime(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }
}
