<?php

declare(strict_types=1);

namespace App\Database;

use InvalidArgumentException;

/**
 * Registro extensível de drivers de banco de dados (OCP).
 * Novos drivers podem ser registrados via register() sem alterar
 * Bootstrap, Connection ou init-db.php.
 */
final class DatabaseDriverFactory
{
    /**
     * @var array<string, callable(array<string, mixed>): DatabaseDriver>
     */
    private array $factories = [];

    public static function default(): self
    {
        $factory = new self();

        $factory->register(
            'sqlite',
            static fn (array $params): DatabaseDriver => new SqliteDriver((string) ($params['path'] ?? '')),
        );

        $factory->register(
            'mysql',
            static fn (array $params): DatabaseDriver => new MysqlDriver(
                (string) ($params['host'] ?? 'mysql'),
                (int) ($params['port'] ?? 3306),
                (string) ($params['database'] ?? 'gestao_condominio'),
                (string) ($params['user'] ?? 'condominio_user'),
                (string) ($params['password'] ?? ''),
            ),
        );

        return $factory;
    }

    /**
     * @param callable(array<string, mixed>): DatabaseDriver $factory
     */
    public function register(string $name, callable $factory): void
    {
        $this->factories[strtolower(trim($name))] = $factory;
    }

    /**
     * @param array<string, mixed> $params
     */
    public function create(string $driver, array $params): DatabaseDriver
    {
        $key = strtolower(trim($driver));

        if (!isset($this->factories[$key])) {
            throw new InvalidArgumentException(sprintf('Driver de banco desconhecido: %s.', $driver));
        }

        return ($this->factories[$key])($params);
    }
}
