<?php

declare(strict_types=1);

namespace App\Database;

use PDO;

/**
 * Contrato de um driver de banco de dados.
 * Concentra conexão, dialeto SQL e inicialização de ambiente/esquema,
 * eliminando condicionais por nome de driver espalhadas pelo sistema (OCP).
 */
interface DatabaseDriver
{
    public function connect(): PDO;

    public function dialect(): SqlDialect;

    public function schemaFile(): string;

    public function prepareEnvironment(): void;

    public function maxConnectionAttempts(): int;

    public function description(): string;
}
