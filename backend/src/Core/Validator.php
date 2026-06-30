<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Validador reutilizável (RQNF4 - campos obrigatórios e demais regras).
 * Acumula erros por campo; usado na inserção/edição de usuários e na
 * disponibilidade dos atendentes.
 */
final class Validator
{
    private array $data;
    private array $errors = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public static function make(array $data): self
    {
        return new self($data);
    }

    private function value(string $field)
    {
        $v = $this->data[$field] ?? null;
        return is_string($v) ? trim($v) : $v;
    }

    /**
     * Valor (já trimado) de um campo - útil para regras customizadas em Requests.
     */
    public function raw(string $field)
    {
        return $this->value($field);
    }

    public function required(string $field, string $label): self
    {
        $v = $this->value($field);
        if ($v === null || $v === '') {
            $this->addError($field, "O campo \"$label\" é obrigatório.");
        }
        return $this;
    }

    public function email(string $field, string $label): self
    {
        $v = $this->value($field);
        if ($v !== null && $v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
            $this->addError($field, "Informe um \"$label\" válido.");
        }
        return $this;
    }

    public function date(string $field, string $label): self
    {
        $v = $this->value($field);
        if ($v !== null && $v !== '' && !self::isValidDate((string) $v)) {
            $this->addError($field, "O campo \"$label\" deve ser uma data válida (AAAA-MM-DD).");
        }
        return $this;
    }

    private static function isValidDate(string $date): bool
    {
        $d = \DateTime::createFromFormat('Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }

    public function time(string $field, string $label): self
    {
        $v = $this->value($field);
        if ($v !== null && $v !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', (string) $v)) {
            $this->addError($field, "O campo \"$label\" deve ser uma hora válida (HH:MM).");
        }
        return $this;
    }

    public function minLength(string $field, int $min, string $label): self
    {
        $v = $this->value($field);
        if ($v !== null && $v !== '' && mb_strlen((string) $v) < $min) {
            $this->addError($field, "O campo \"$label\" deve ter no mínimo $min caracteres.");
        }
        return $this;
    }

    public function equals(string $field, string $otherField, string $label): self
    {
        if (($this->value($field)) !== ($this->value($otherField))) {
            $this->addError($field, "O campo \"$label\" não confere.");
        }
        return $this;
    }

    public function in(string $field, array $allowed, string $label): self
    {
        $v = $this->value($field);
        if ($v !== null && $v !== '' && !in_array($v, $allowed, true)) {
            $this->addError($field, "Valor inválido para \"$label\".");
        }
        return $this;
    }

    /**
     * Regra customizada: adiciona erro se a condição for falsa.
     */
    public function rule(bool $passes, string $field, string $message): self
    {
        if (!$passes) {
            $this->addError($field, $message);
        }
        return $this;
    }

    public function addError(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }

    public function fails(): bool
    {
        return !empty($this->errors);
    }

    /**
     * Dispara uma ValidationException (→ HTTP 400) se houver erros.
     * Centraliza a checagem usada pela camada de Request.
     */
    public function throwIfFails(string $message = 'Verifique os campos informados.'): void
    {
        if ($this->fails()) {
            throw new ValidationException($this->firstErrors(), $message);
        }
    }

    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * Primeira mensagem de cada campo (formato amigável para o front).
     */
    public function firstErrors(): array
    {
        $out = [];
        foreach ($this->errors as $field => $messages) {
            $out[$field] = $messages[0];
        }
        return $out;
    }
}
