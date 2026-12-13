<?php

declare(strict_types=1);

namespace App\Exception;

use Throwable;

/**
 * Conflito de unicidade de (bloco, numero_apartamento) vindo da persistência.
 */
final class UnidadeConflictException extends DomainConflictException
{
    public const MENSAGEM_PADRAO = 'Já existe uma unidade cadastrada com este bloco e apartamento.';

    public function __construct(string $message = self::MENSAGEM_PADRAO, ?Throwable $previous = null)
    {
        parent::__construct('unidade_conflict', 'numero_apartamento', $message, $previous);
    }
}
