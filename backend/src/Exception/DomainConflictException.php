<?php

declare(strict_types=1);

namespace App\Exception;

use RuntimeException;
use Throwable;

/**
 * Base para conflitos de unicidade/domínio vindos da persistência.
 * Permite que o ErrorHandler traduza qualquer conflito de domínio para 409
 * sem precisar ser editado para cada nova entidade (OCP).
 */
abstract class DomainConflictException extends RuntimeException
{
    public function __construct(
        private readonly string $errorCode,
        private readonly string $field,
        string $message,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function errorCode(): string
    {
        return $this->errorCode;
    }

    public function field(): string
    {
        return $this->field;
    }
}
