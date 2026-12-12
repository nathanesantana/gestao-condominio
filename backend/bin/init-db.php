<?php

declare(strict_types=1);

use App\Config\Config;
use App\Database\Connection;

require dirname(__DIR__) . '/src/autoload.php';

$driver = Config::dbDriver();

if ($driver === 'mysql') {
    $schemaPath = dirname(__DIR__) . '/database/schema.mysql.sql';
    $schema = file_get_contents($schemaPath);

    if ($schema === false) {
        fwrite(STDERR, "[init-db] Arquivo database/schema.mysql.sql não encontrado." . PHP_EOL);
        exit(1);
    }

    $tentativas = 20;
    $pdo = null;
    $ultimoErro = null;

    for ($tentativa = 1; $tentativa <= $tentativas; $tentativa++) {
        try {
            $pdo = Connection::fromConfig();
            break;
        } catch (PDOException $erro) {
            $ultimoErro = $erro;
            fwrite(
                STDERR,
                sprintf("[init-db] Aguardando MySQL (%d/%d): %s%s", $tentativa, $tentativas, $erro->getMessage(), PHP_EOL),
            );
            sleep(1);
        }
    }

    if ($pdo === null) {
        fwrite(
            STDERR,
            sprintf("[init-db] Não foi possível conectar ao MySQL: %s%s", $ultimoErro?->getMessage() ?? 'erro desconhecido', PHP_EOL),
        );
        exit(1);
    }

    $pdo->exec($schema);

    fwrite(
        STDOUT,
        sprintf(
            "[init-db] Banco MySQL pronto em %s:%d/%s%s",
            Config::mysqlHost(),
            Config::mysqlPort(),
            Config::mysqlDatabase(),
            PHP_EOL,
        ),
    );
    exit(0);
}

$dbPath = Config::dbPath();
$dbDir = dirname($dbPath);

if (!is_dir($dbDir) && !mkdir($dbDir, 0775, true) && !is_dir($dbDir)) {
    fwrite(STDERR, sprintf("[init-db] Não foi possível criar o diretório: %s%s", $dbDir, PHP_EOL));
    exit(1);
}

$schema = file_get_contents(dirname(__DIR__) . '/database/schema.sql');

if ($schema === false) {
    fwrite(STDERR, "[init-db] Arquivo database/schema.sql não encontrado." . PHP_EOL);
    exit(1);
}

Connection::create($dbPath)->exec($schema);

fwrite(STDOUT, sprintf("[init-db] Banco SQLite pronto em %s%s", $dbPath, PHP_EOL));
