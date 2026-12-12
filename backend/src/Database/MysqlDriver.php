<?php

declare(strict_types=1);

namespace App\Database;

use PDO;

final class MysqlDriver implements DatabaseDriver
{
    public function __construct(
        private readonly string $host,
        private readonly int $port,
        private readonly string $database,
        private readonly string $user,
        private readonly string $password,
    ) {
    }

    public function connect(): PDO
    {
        return Connection::mysql(
            $this->host,
            $this->port,
            $this->database,
            $this->user,
            $this->password,
        );
    }

    public function dialect(): SqlDialect
    {
        return new MysqlDialect();
    }

    public function schemaFile(): string
    {
        return 'schema.mysql.sql';
    }

    public function prepareEnvironment(): void
    {
        // MySQL roda em serviço dedicado; não há diretório local a criar.
    }

    public function maxConnectionAttempts(): int
    {
        return 20;
    }

    public function description(): string
    {
        return sprintf('MySQL em %s:%d/%s', $this->host, $this->port, $this->database);
    }
}
