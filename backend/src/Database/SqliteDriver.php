<?php

declare(strict_types=1);

namespace App\Database;

use PDO;
use RuntimeException;

final class SqliteDriver implements DatabaseDriver
{
    public function __construct(private readonly string $dbPath)
    {
    }

    public function connect(): PDO
    {
        return Connection::sqlite($this->dbPath);
    }

    public function dialect(): SqlDialect
    {
        return new SqliteDialect();
    }

    public function schemaFile(): string
    {
        return 'schema.sql';
    }

    public function prepareEnvironment(): void
    {
        $dbDir = dirname($this->dbPath);

        if (!is_dir($dbDir) && !mkdir($dbDir, 0775, true) && !is_dir($dbDir)) {
            throw new RuntimeException(sprintf('Não foi possível criar o diretório: %s', $dbDir));
        }
    }

    public function maxConnectionAttempts(): int
    {
        return 1;
    }

    public function description(): string
    {
        return sprintf('SQLite em %s', $this->dbPath);
    }
}
