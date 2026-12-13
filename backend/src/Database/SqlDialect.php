<?php

declare(strict_types=1);

namespace App\Database;

use PDOException;

/**
 * Primitivas de dialeto SQL independentes de entidade de domínio (OCP / ISP).
 * Repositórios compõem suas próprias consultas usando estas primitivas,
 * sem precisar modificar dialetos quando novos CRUDs são adicionados.
 */
interface SqlDialect
{
    public function caseInsensitiveCollation(): string;

    public function currentTimestampSql(): string;

    public function isIntegrityViolation(PDOException $exception): bool;

    /**
     * Verifica se a exceção representa violação de unicidade contendo todos
     * os identificadores informados (nomes de coluna ou chave única).
     *
     * @param string[] $termosObrigatorios
     */
    public function isUniqueViolation(PDOException $exception, array $termosObrigatorios): bool;

    public function isForeignKeyViolation(PDOException $exception): bool;
}
