<?php

declare(strict_types=1);

namespace App\Database;

use PDO;

/**
 * Fábrica pura de conexões PDO.
 * Não lê variáveis de ambiente nem conhece Config (DIP): os parâmetros entram
 * explicitamente pelos drivers.
 */
final class Connection
{
    public static function sqlite(string $dbPath): PDO
    {
        $pdo = new PDO('sqlite:' . $dbPath, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 5000');

        return $pdo;
    }

    public static function mysql(
        string $host,
        int $port,
        string $database,
        string $user,
        string $password,
    ): PDO {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $database);

        return new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            // Garante que rowCount() em UPDATE devolva linhas encontradas, não apenas alteradas.
            PDO::MYSQL_ATTR_FOUND_ROWS => true,
        ]);
    }
}
