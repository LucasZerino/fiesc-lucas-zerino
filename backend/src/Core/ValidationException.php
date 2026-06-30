<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Erro de validação (entrada ou regra de negócio).
 * É capturado no Router e convertido em uma resposta 400 (RQNF2),
 * carregando os erros por campo para o frontend (RQNF3/RQNF4).
 *
 * Permite que tanto a camada de Request (formato) quanto os Services
 * (regras de negócio, ex.: e-mail único) sinalizem falhas sem depender
 * diretamente de Response/HTTP.
 */
final class ValidationException extends RuntimeException
{
    /** @var array<string, string> */
    private array $errors;

    /**
     * @param array<string, string> $errors mapa campo => mensagem
     */
    public function __construct(array $errors, string $message = 'Verifique os campos informados.')
    {
        parent::__construct($message);
        $this->errors = $errors;
    }

    /**
     * @return array<string, string>
     */
    public function errors(): array
    {
        return $this->errors;
    }
}
