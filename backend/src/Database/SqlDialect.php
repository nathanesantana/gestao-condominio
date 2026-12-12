<?php

declare(strict_types=1);

namespace App\Database;

use PDOException;

/**
 * Encapsula apenas o que varia entre dialetos SQL usados via PDO.
 * Permite estender para novos bancos sem duplicar o repositório (OCP).
 */
interface SqlDialect
{
    public function orderByNome(): string;

    public function currentTimestampSql(): string;

    public function isIntegrityViolation(PDOException $exception): bool;

    public function isCpfUniqueViolation(PDOException $exception): bool;
}
