<?php

declare(strict_types=1);

namespace App\Database;

use PDOException;

final class MysqlDialect implements SqlDialect
{
    public function orderByNome(): string
    {
        return 'nome COLLATE utf8mb4_unicode_ci, id';
    }

    public function currentTimestampSql(): string
    {
        return 'CURRENT_TIMESTAMP';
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

        return str_contains($mensagem, 'cpf') && str_contains($mensagem, 'duplicate');
    }
}
