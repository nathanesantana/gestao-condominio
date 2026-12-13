<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Contrato de validação de unidades habitacionais (DIP).
 */
interface UnidadeValidatorInterface
{
    /**
     * @param array<string, mixed> $dados
     */
    public function validar(array $dados): ValidationResult;
}
