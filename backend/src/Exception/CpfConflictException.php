<?php

declare(strict_types=1);

namespace App\Exception;

use Throwable;

/**
 * Conflito de unicidade de CPF vindo da camada de persistência (corrida
 * entre a pré-checagem do serviço e o INSERT/UPDATE no banco).
 */
final class CpfConflictException extends DomainConflictException
{
    public const MENSAGEM_PADRAO = 'Já existe um morador cadastrado com este CPF.';

    public function __construct(string $message = self::MENSAGEM_PADRAO, ?Throwable $previous = null)
    {
        parent::__construct('cpf_conflict', 'cpf', $message, $previous);
    }
}
