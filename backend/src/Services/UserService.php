<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\ValidationException;
use App\Models\User;

/**
 * Regras de negócio de usuário (RQF 1.2 e 1.3).
 * A validação de formato fica na camada de Request; aqui ficam as regras
 * que dependem do domínio/persistência (e-mail único, default de perfil,
 * proteção contra escalonamento na edição).
 */
final class UserService
{
    /**
     * Cria um usuário aplicando as regras de negócio (RQF 1.2).
     * Pressupõe que o formato já foi validado por StoreUserRequest.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $email = trim((string) ($data['email'] ?? ''));

        // Regra de negócio: e-mail único na base (RQF 1.2)
        if (User::emailExists($email)) {
            throw new ValidationException(['email' => 'Este e-mail já está cadastrado.']);
        }

        return User::create([
            'nome'   => trim((string) ($data['nome'] ?? '')),
            'email'  => $email,
            'senha'  => (string) $data['senha'],
            'perfil' => $this->resolvePerfil($data['perfil'] ?? null),
        ]);
    }

    /**
     * Atualiza um usuário (RQF 1.3): nome e perfil (e-mail/senha não editáveis).
     *
     * @param array{id:int, perfil:string} $current usuário autenticado
     * @param array{perfil:string}         $target  usuário sendo editado
     * @param array<string, mixed>         $data    dados validados
     */
    public function update(int $id, array $current, array $target, array $data): void
    {
        $perfil = $this->resolveUpdatePerfil($current, $target, $data['perfil'] ?? null);

        // Não permite rebaixar o ÚLTIMO administrador (evita travar o sistema
        // sem ninguém com permissão de admin).
        $rebaixandoAdmin = $target['perfil'] === User::PERFIL_ADMIN
            && $perfil === User::PERFIL_ATENDENTE;
        if ($rebaixandoAdmin && User::countAdmins() <= 1) {
            throw new ValidationException(
                ['perfil' => 'Não é possível rebaixar o último administrador.']
            );
        }

        User::update($id, [
            'nome'   => trim((string) $data['nome']),
            'perfil' => $perfil,
        ]);
    }

    /**
     * Define o perfil na inserção aplicando o default "atendente" (Decisão #1).
     */
    public function resolvePerfil($perfil): string
    {
        $perfil = is_string($perfil) ? trim($perfil) : '';
        return in_array($perfil, User::perfis(), true) ? $perfil : User::PERFIL_ATENDENTE;
    }

    /**
     * Resolve o perfil na edição sem usar default:
     * - Admin: aplica o perfil informado se válido; senão mantém o atual.
     * - Atendente: mantém o perfil atual (Decisão #3 - evita escalonamento).
     */
    private function resolveUpdatePerfil(array $current, array $target, $informado): string
    {
        $informado = is_string($informado) ? trim($informado) : '';
        $podeAlterar = $current['perfil'] === User::PERFIL_ADMIN
            && in_array($informado, User::perfis(), true);

        return $podeAlterar ? $informado : $target['perfil'];
    }
}
