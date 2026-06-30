<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\ValidationException;
use App\Models\Availability;
use App\Models\User;
use App\Requests\StoreAvailabilityRequest;

/**
 * RQF 2.2 - Cadastro de disponibilidade do atendente.
 * Apenas administradores podem cadastrar/alterar a disponibilidade.
 */
final class AvailabilityController
{
    /**
     * Lista as janelas de um atendente (tela de gestão - admin).
     */
    public function index(Request $request): void
    {
        Auth::requireAdmin($request);

        $atendenteId = (int) $request->query('atendente', 0);
        if ($atendenteId <= 0) {
            Response::error('Informe o atendente.', 400, ['atendente' => 'Selecione um atendente.']);
        }

        Response::json([
            'dias_semana'      => Availability::DIAS_SEMANA,
            'disponibilidades' => Availability::forAtendente($atendenteId),
        ], 200);
    }

    public function store(Request $request): void
    {
        Auth::requireAdmin($request);

        $data = StoreAvailabilityRequest::validate($request->all());

        // Regra de negócio: atendente deve existir e ter o perfil atendente.
        $atendenteId = (int) $data['atendente_id'];
        if (!User::isAtendente($atendenteId)) {
            throw new ValidationException(['atendente_id' => 'Selecione um atendente válido.']);
        }

        $diaSemana = (int) $data['dia_semana'];
        $ini = (string) $data['hora_inicial'];
        $fim = (string) $data['hora_final'];

        // Evita expediente idêntico duplicado (retorno amigável em vez de 500).
        if (Availability::exists($atendenteId, $diaSemana, $ini, $fim)) {
            throw new ValidationException(['hora_inicial' => 'Já existe um expediente idêntico para esse atendente nesse dia.']);
        }

        $id = Availability::create([
            'atendente_id' => $atendenteId,
            'dia_semana'   => $diaSemana,
            'hora_inicial' => $ini,
            'hora_final'   => $fim,
            'ativo'        => self::toBool($data['ativo']),
        ]);

        Response::json(['id' => $id, 'message' => 'Disponibilidade cadastrada com sucesso.'], 201);
    }

    private static function toBool($value): bool
    {
        return in_array($value, [true, 1, '1', 'true', 'on', 'sim'], true);
    }
}
