<?php

declare(strict_types=1);

namespace App\Requests;

use App\Core\Validator;

/**
 * Base das classes de Request (validação de ENTRADA, por endpoint).
 *
 * Cada Request concreto declara apenas as regras de formato/obrigatoriedade
 * (RQNF4). As regras de negócio (e-mail único, atendente válido, etc.)
 * permanecem nos Services/Models. Em caso de falha, dispara uma
 * ValidationException (capturada no Router → HTTP 400).
 */
abstract class FormRequest
{
    /**
     * Declara as regras de validação sobre o Validator recebido.
     */
    abstract protected function rules(Validator $v): Validator;

    /**
     * Mensagem geral exibida quando a validação falha.
     */
    protected function message(): string
    {
        return 'Verifique os campos informados.';
    }

    /**
     * Valida os dados de entrada e os devolve. Dispara 400 se inválidos.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public static function validate(array $data): array
    {
        $request = new static();
        $request->rules(Validator::make($data))->throwIfFails($request->message());
        return $data;
    }
}
