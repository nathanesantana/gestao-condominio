<?php

declare(strict_types=1);

namespace App\Exception;

use RuntimeException;
use Throwable;

/**
 * Conflito de unicidade de CPF vindo da camada de persistência (corrida
 * entre a pré-checagem do serviço e o INSERT/UPDATE no banco).
 * Não carrega status HTTP: a tradução para 409 fica em App\Http\ErrorHandler.
 */
final class CpfConflictException extends RuntimeException
{
    public const MENSAGEM_PADRAO = 'Já existe um morador cadastrado com este CPF.';

    public function __construct(string $message = self::MENSAGEM_PADRAO, ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
