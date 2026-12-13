<?php

declare(strict_types=1);

use App\Config\Config;
use App\Database\DatabaseDriverFactory;

require dirname(__DIR__) . '/src/autoload.php';

try {
    $driver = DatabaseDriverFactory::default()->create(Config::dbDriver(), Config::dbParams());
    $driver->prepareEnvironment();
} catch (Throwable $erro) {
    fwrite(STDERR, sprintf("[init-db] Falha ao preparar driver: %s%s", $erro->getMessage(), PHP_EOL));
    exit(1);
}

$schemaPath = dirname(__DIR__) . '/database/' . $driver->schemaFile();
$schema = file_get_contents($schemaPath);

if ($schema === false) {
    fwrite(STDERR, sprintf("[init-db] Arquivo database/%s não encontrado.%s", $driver->schemaFile(), PHP_EOL));
    exit(1);
}

$tentativas = max(1, $driver->maxConnectionAttempts());
$pdo = null;
$ultimoErro = null;

for ($tentativa = 1; $tentativa <= $tentativas; $tentativa++) {
    try {
        $pdo = $driver->connect();
        break;
    } catch (PDOException $erro) {
        $ultimoErro = $erro;

        if ($tentativa < $tentativas) {
            fwrite(
                STDERR,
                sprintf(
                    "[init-db] Aguardando %s (%d/%d): %s%s",
                    $driver->description(),
                    $tentativa,
                    $tentativas,
                    $erro->getMessage(),
                    PHP_EOL,
                ),
            );
            sleep(1);
        }
    }
}

if ($pdo === null) {
    fwrite(
        STDERR,
        sprintf(
            "[init-db] Não foi possível conectar a %s: %s%s",
            $driver->description(),
            $ultimoErro?->getMessage() ?? 'erro desconhecido',
            PHP_EOL,
        ),
    );
    exit(1);
}

$semComentarios = preg_replace('/^\s*--.*$/m', '', $schema) ?? $schema;
$comandos = array_values(array_filter(array_map('trim', explode(';', $semComentarios))));

foreach ($comandos as $comando) {
    $pdo->exec($comando);
}

fwrite(STDOUT, sprintf("[init-db] Banco %s pronto%s", $driver->description(), PHP_EOL));
