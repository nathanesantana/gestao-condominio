<?php

declare(strict_types=1);

namespace App\Exception;

use RuntimeException;
use Throwable;

/**
 * Violação de integridade na persistência que não corresponde a um conflito
 * específico de domínio (ex.: NOT NULL, FOREIGN KEY, CHECK).
 * A tradução para 409 fica em App\Http\ErrorHandler.
 */
final class IntegrityConflictException extends RuntimeException
{
    public const MENSAGEM_PADRAO = 'A operação viola uma restrição de integridade do banco de dados.';

    public function __construct(string $message = self::MENSAGEM_PADRAO, ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
