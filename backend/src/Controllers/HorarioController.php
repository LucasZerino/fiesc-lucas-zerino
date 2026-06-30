<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Time;
use App\Core\ValidationException;
use App\Models\Horario;
use App\Requests\HorarioRequest;

/**
 * Catálogo de horários (slots) - Decisão #2.
 * Listagem para qualquer usuário autenticado; criação/edição/remoção apenas
 * para administradores. Gerenciado via API (sem tela no front).
 */
final class HorarioController
{
    /** Duração predefinida de cada slot do catálogo, em minutos (1h). */
    private const DURACAO_MIN = 60;

    public function index(Request $request): void
    {
        Auth::requireLogin($request);
        Response::json(['horarios' => Horario::all()], 200);
    }

    public function store(Request $request): void
    {
        Auth::requireAdmin($request);

        $data = HorarioRequest::validate($request->all());
        [$ini, $fim] = $this->normalizadas($data);

        if (Horario::overlaps($ini, $fim)) {
            throw new ValidationException(['hora_inicial' => 'Este horário se sobrepõe a outro do catálogo.']);
        }

        $id = Horario::create([
            'hora_inicial' => $ini,
            'hora_final'   => $fim,
            'ativo'        => self::ativoFrom($data, true),
        ]);

        Response::json(['id' => $id, 'message' => 'Horário cadastrado no catálogo.'], 201);
    }

    public function update(Request $request, array $params): void
    {
        Auth::requireAdmin($request);
        $id = (int) $params['id'];

        if (!Horario::find($id)) {
            Response::error('Horário não encontrado.', 404);
        }

        $data = HorarioRequest::validate($request->all());
        [$ini, $fim] = $this->normalizadas($data);

        if (Horario::overlaps($ini, $fim, $id)) {
            throw new ValidationException(['hora_inicial' => 'Este horário se sobrepõe a outro do catálogo.']);
        }

        Horario::update($id, [
            'hora_inicial' => $ini,
            'hora_final'   => $fim,
            'ativo'        => self::ativoFrom($data, true),
        ]);

        Response::json(['message' => 'Horário atualizado.'], 200);
    }

    public function destroy(Request $request, array $params): void
    {
        Auth::requireAdmin($request);
        $id = (int) $params['id'];

        if (!Horario::find($id)) {
            Response::error('Horário não encontrado.', 404);
        }

        Horario::delete($id);
        Response::json(['message' => 'Horário removido do catálogo.'], 200);
    }

    /**
     * A partir da hora inicial informada, deriva o slot (início normalizado em
     * "HH:MM" e fim = início + DURACAO_MIN). O fim NÃO é informado pelo cliente.
     *
     * @return array{0:string, 1:string}
     */
    private function normalizadas(array $data): array
    {
        $iniMin = Time::toMinutes((string) $data['hora_inicial']);
        $fimMin = $iniMin + self::DURACAO_MIN;

        if ($fimMin > 24 * 60) {
            throw new ValidationException(['hora_inicial' => 'Horário inicial muito tarde para um slot de 1h.']);
        }

        return [Time::toTime($iniMin), Time::toTime($fimMin)];
    }

    private static function ativoFrom(array $data, bool $default): bool
    {
        if (!array_key_exists('ativo', $data)) {
            return $default;
        }
        return in_array($data['ativo'], [true, 1, '1', 'true', 'on', 'sim'], true);
    }
}
