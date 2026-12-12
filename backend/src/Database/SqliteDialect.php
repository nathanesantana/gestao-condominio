<?php

declare(strict_types=1);

namespace App\Database;

use PDOException;

final class SqliteDialect implements SqlDialect
{
    public function orderByNome(): string
    {
        return 'nome COLLATE NOCASE, id';
    }

    public function currentTimestampSql(): string
    {
        return "strftime('%Y-%m-%dT%H:%M:%SZ', 'now')";
    }

    public function isIntegrityViolation(PDOException $exception): bool
    {
        return (string) $exception->getCode() === '23000';
    }

    public function isCpfUniqueViolation(PDOException $exception): bool
    {
        if (!$this->isIntegrityViolation($exception)) {
            return false;
        }

        $mensagem = strtolower($exception->getMessage());

        return str_contains($mensagem, 'cpf') && str_contains($mensagem, 'unique');
    }
}
