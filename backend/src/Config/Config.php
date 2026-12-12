<?php

declare(strict_types=1);

namespace App\Config;

final class Config
{
    public static function dbDriver(): string
    {
        $driver = strtolower(trim((string) getenv('DB_DRIVER')));

        return $driver === 'mysql' ? 'mysql' : 'sqlite';
    }

    public static function dbPath(): string
    {
        $path = getenv('DB_PATH');

        if (is_string($path) && $path !== '') {
            return $path;
        }

        return dirname(__DIR__, 2) . '/var/pessoas.sqlite';
    }

    public static function mysqlHost(): string
    {
        return self::env('DB_HOST', 'mysql');
    }

    public static function mysqlPort(): int
    {
        $port = (int) self::env('DB_PORT', '3306');

        return $port > 0 ? $port : 3306;
    }

    public static function mysqlDatabase(): string
    {
        return self::env('DB_NAME', 'crud_pessoas');
    }

    public static function mysqlUser(): string
    {
        return self::env('DB_USER', 'crud_user');
    }

    public static function mysqlPassword(): string
    {
        $password = getenv('DB_PASS');

        return is_string($password) ? $password : '';
    }

    /**
     * Origens autorizadas a chamar a API pelo navegador (CORS).
     *
     * @return string[]
     */
    public static function corsAllowedOrigins(): array
    {
        $value = getenv('CORS_ALLOWED_ORIGINS');

        if (!is_string($value) || trim($value) === '') {
            return ['http://localhost:8080', 'http://127.0.0.1:8080'];
        }

        return array_values(array_filter(array_map('trim', explode(',', $value))));
    }

    private static function env(string $name, string $default): string
    {
        $value = getenv($name);

        if (is_string($value) && $value !== '') {
            return $value;
        }

        return $default;
    }
}
