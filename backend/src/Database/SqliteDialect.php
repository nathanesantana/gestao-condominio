<?php

declare(strict_types=1);

namespace App\Database;

use PDOException;

final class SqliteDialect implements SqlDialect
{
    public function caseInsensitiveCollation(): string
    {
        return 'COLLATE NOCASE';
    }

    public function currentTimestampSql(): string
    {
        return "strftime('%Y-%m-%dT%H:%M:%SZ', 'now')";
    }

    public function isIntegrityViolation(PDOException $exception): bool
    {
        return (string) $exception->getCode() === '23000';
    }

    public function isUniqueViolation(PDOException $exception, array $termosObrigatorios): bool
    {
        if (!$this->isIntegrityViolation($exception)) {
            return false;
        }

        $mensagem = strtolower($exception->getMessage());

        if (!str_contains($mensagem, 'unique')) {
            return false;
        }

        foreach ($termosObrigatorios as $termo) {
            if (!str_contains($mensagem, strtolower($termo))) {
                return false;
            }
        }

        return true;
    }

    public function isForeignKeyViolation(PDOException $exception): bool
    {
        if (!$this->isIntegrityViolation($exception)) {
            return false;
        }

        return str_contains(strtolower($exception->getMessage()), 'foreign key constraint');
    }
}
