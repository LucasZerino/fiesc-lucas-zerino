<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Formatação de datas para apresentação (camada de saída).
 * O banco e a API recebem datas em ISO (AAAA-MM-DD); as RESPOSTAS exibem
 * no formato brasileiro (dd/mm/aaaa). Interpretação no fuso America/Sao_Paulo
 * (definido no bootstrap).
 */
final class Dates
{
    /**
     * Converte uma data ISO (AAAA-MM-DD) para dd/mm/aaaa.
     * Retorna a string original se não for uma data ISO válida.
     */
    public static function toBr(string $iso): string
    {
        $d = \DateTimeImmutable::createFromFormat('Y-m-d', $iso);
        return $d ? $d->format('d/m/Y') : $iso;
    }
}
