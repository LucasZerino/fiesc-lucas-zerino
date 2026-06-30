<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Time;
use App\Models\Availability;
use App\Models\Appointment;
use App\Models\Horario;

/**
 * Regras de negócio da agenda (RQF 2.3): cálculo dos horários disponíveis.
 *
 * Os slots NÃO são duplicados no banco: vêm do catálogo global `horarios`
 * (Decisão #2). Para um (atendente, data):
 *   1. deriva o dia da semana;
 *   2. busca o EXPEDIENTE ativo do atendente naquele dia (disponibilidades);
 *   3. seleciona os slots do catálogo que cabem dentro do expediente;
 *   4. marca como ocupados os que coincidem com agendamentos existentes.
 */
final class AvailabilityService
{
    /**
     * Todos os slots do dia com o status de ocupação (RQF 2.3).
     * Slots ocupados trazem o id do agendamento e o cliente (para permitir o
     * cancelamento e exibir quem ocupa).
     *
     * @return array<int, array{inicio:string, fim:string, ocupado:bool, agendamento_id:?int, cliente_nome:?string}>
     */
    public function slotsWithStatus(int $atendenteId, string $date): array
    {
        $occupied = Appointment::forAtendenteOnDate($atendenteId, $date);

        $slots = [];
        foreach ($this->gridSlots($atendenteId, $date) as $slot) {
            $ag = $this->occupyingAppointment($slot, $occupied);
            $slots[] = [
                'inicio'         => $slot['inicio'],
                'fim'            => $slot['fim'],
                'ocupado'        => $ag !== null,
                'agendamento_id' => $ag !== null ? (int) $ag['id'] : null,
                'cliente_nome'   => $ag['cliente_nome'] ?? null,
            ];
        }

        return $slots;
    }

    /**
     * Slots do catálogo que o atendente OFERECE naquele dia (catálogo ∩ expediente),
     * sem considerar ocupação. Base comum da consulta e da validação do agendamento.
     *
     * @return array<int, array{inicio:string, fim:string}>
     */
    public function gridSlots(int $atendenteId, string $date): array
    {
        $diaSemana = (int) (new \DateTimeImmutable($date))->format('w'); // 0=Dom..6=Sáb
        $expediente = Availability::activeWindows($atendenteId, $diaSemana);
        if (empty($expediente)) {
            return [];
        }

        $slots = [];
        foreach (Horario::ativos() as $h) {
            if ($this->cabeNoExpediente($h, $expediente)) {
                $slots[] = [
                    'inicio' => $this->fmt($h['hora_inicial']),
                    'fim'    => $this->fmt($h['hora_final']),
                ];
            }
        }

        return $slots;
    }

    /**
     * Retorna o slot ofertado que começa exatamente em $ini, ou null.
     * Usado para validar/derivar um agendamento a partir do horário inicial.
     *
     * @return array{inicio:string, fim:string}|null
     */
    public function slotAt(int $atendenteId, string $date, string $ini): ?array
    {
        foreach ($this->gridSlots($atendenteId, $date) as $slot) {
            if ($slot['inicio'] === $ini) {
                return $slot;
            }
        }

        return null;
    }

    /**
     * O slot do catálogo cabe em alguma faixa ativa do expediente?
     *
     * @param array{hora_inicial:string, hora_final:string} $slot
     * @param array<int, array{hora_inicial:string, hora_final:string}> $expediente
     */
    private function cabeNoExpediente(array $slot, array $expediente): bool
    {
        $sIni = Time::toMinutes($slot['hora_inicial']);
        $sFim = Time::toMinutes($slot['hora_final']);

        foreach ($expediente as $w) {
            if (Time::toMinutes($w['hora_inicial']) <= $sIni && $sFim <= Time::toMinutes($w['hora_final'])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Retorna o agendamento que ocupa o slot (sobreposição de intervalos), ou null.
     *
     * @param array{inicio:string, fim:string} $slot
     * @param array<int, array<string, mixed>> $occupied
     * @return array<string, mixed>|null
     */
    private function occupyingAppointment(array $slot, array $occupied): ?array
    {
        $sIni = Time::toMinutes($slot['inicio']);
        $sFim = Time::toMinutes($slot['fim']);

        foreach ($occupied as $ag) {
            $aIni = Time::toMinutes($ag['hora_inicial']);
            $aFim = Time::toMinutes($ag['hora_final']);
            // Sobreposição de intervalos: [sIni,sFim) ∩ [aIni,aFim) ≠ ∅
            if ($sIni < $aFim && $aIni < $sFim) {
                return $ag;
            }
        }

        return null;
    }

    /**
     * Normaliza "HH:MM:SS" (vindo do banco) para "HH:MM".
     */
    private function fmt(string $time): string
    {
        return Time::toTime(Time::toMinutes($time));
    }
}
