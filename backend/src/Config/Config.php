<?php

declare(strict_types=1);

namespace App\Config;

/**
 * Adaptador de variáveis de ambiente.
 * Usado apenas na borda (Bootstrap e bin/init-db.php).
 */
final class Config
{
    public static function dbDriver(): string
    {
        $driver = strtolower(trim((string) getenv('DB_DRIVER')));

        return $driver !== '' ? $driver : 'sqlite';
    }

    public static function dbPath(): string
    {
        return self::env('DB_PATH', dirname(__DIR__, 2) . '/var/condominio.sqlite');
    }

    public static function dbHost(): string
    {
        return self::env('DB_HOST', 'mysql');
    }

    public static function dbPort(): int
    {
        $port = (int) self::env('DB_PORT', '3306');

        return $port > 0 ? $port : 3306;
    }

    public static function dbName(): string
    {
        return self::env('DB_NAME', 'gestao_condominio');
    }

    public static function dbUser(): string
    {
        return self::env('DB_USER', 'condominio_user');
    }

    public static function dbPassword(): string
    {
        $password = getenv('DB_PASS');

        return is_string($password) ? $password : '';
    }

    /**
     * Parâmetros de conexão lidos do ambiente, entregues ao DatabaseDriverFactory.
     *
     * @return array{path: string, host: string, port: int, database: string, user: string, password: string}
     */
    public static function dbParams(): array
    {
        return [
            'path' => self::dbPath(),
            'host' => self::dbHost(),
            'port' => self::dbPort(),
            'database' => self::dbName(),
            'user' => self::dbUser(),
            'password' => self::dbPassword(),
        ];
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
