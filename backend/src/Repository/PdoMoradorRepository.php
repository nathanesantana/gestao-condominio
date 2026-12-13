<?php

declare(strict_types=1);

namespace App\Repository;

use App\Database\SqlDialect;
use App\Database\SqliteDialect;
use App\Domain\Cpf;
use App\Domain\Morador;
use App\Exception\CpfConflictException;
use App\Exception\IntegrityConflictException;
use PDO;
use PDOException;

final class PdoMoradorRepository implements MoradorRepository
{
    private const COLUMNS = 'id, nome, cpf, rg, nome_genitora';

    public function __construct(
        private readonly PDO $pdo,
        private readonly SqlDialect $dialect = new SqliteDialect(),
    ) {
    }

    public function paginar(int $limite, int $deslocamento): array
    {
        $statement = $this->pdo->prepare(
            'SELECT ' . self::COLUMNS
            . ' FROM moradores ORDER BY nome ' . $this->dialect->caseInsensitiveCollation() . ', id'
            . ' LIMIT :limite OFFSET :deslocamento',
        );
        $statement->bindValue(':limite', $limite, PDO::PARAM_INT);
        $statement->bindValue(':deslocamento', $deslocamento, PDO::PARAM_INT);
        $statement->execute();

        return array_map([$this, 'hydrate'], $statement->fetchAll());
    }

    public function contar(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM moradores')->fetchColumn();
    }

    public function buscar(int $id): ?Morador
    {
        $statement = $this->pdo->prepare('SELECT ' . self::COLUMNS . ' FROM moradores WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    public function buscarPorCpf(string $cpf): ?Morador
    {
        $statement = $this->pdo->prepare('SELECT ' . self::COLUMNS . ' FROM moradores WHERE cpf = :cpf');
        $statement->execute(['cpf' => $cpf]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    public function criar(Morador $morador): Morador
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO moradores (nome, cpf, rg, nome_genitora) VALUES (:nome, :cpf, :rg, :nome_genitora)',
        );

        try {
            $statement->execute($this->toParameters($morador));
        } catch (PDOException $exception) {
            $this->traduzirErroDePersistencia($exception);
        }

        return $morador->comId((int) $this->pdo->lastInsertId());
    }

    public function atualizar(Morador $morador): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE moradores
                SET nome = :nome,
                    cpf = :cpf,
                    rg = :rg,
                    nome_genitora = :nome_genitora,
                    atualizado_em = ' . $this->dialect->currentTimestampSql() . '
              WHERE id = :id',
        );

        try {
            $statement->execute($this->toParameters($morador) + ['id' => $morador->id()]);
        } catch (PDOException $exception) {
            $this->traduzirErroDePersistencia($exception);
        }

        return $statement->rowCount() > 0;
    }

    public function remover(int $id): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM moradores WHERE id = :id');

        try {
            $statement->execute(['id' => $id]);
        } catch (PDOException $exception) {
            if ($this->dialect->isForeignKeyViolation($exception)) {
                throw new IntegrityConflictException(
                    'Não é possível excluir um morador vinculado a uma ou mais unidades.',
                    $exception,
                );
            }

            $this->traduzirErroDePersistencia($exception);
        }

        return $statement->rowCount() > 0;
    }

    private function traduzirErroDePersistencia(PDOException $exception): never
    {
        if ($this->dialect->isUniqueViolation($exception, ['cpf'])) {
            throw new CpfConflictException(previous: $exception);
        }

        if ($this->dialect->isIntegrityViolation($exception)) {
            throw new IntegrityConflictException(previous: $exception);
        }

        throw $exception;
    }

    /**
     * @return array<string, string>
     */
    private function toParameters(Morador $morador): array
    {
        return [
            'nome' => $morador->nome(),
            'cpf' => $morador->cpf()->digitos(),
            'rg' => $morador->rg(),
            'nome_genitora' => $morador->nomeGenitora(),
        ];
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Morador
    {
        return new Morador(
            (int) $row['id'],
            (string) $row['nome'],
            new Cpf((string) $row['cpf']),
            (string) $row['rg'],
            (string) $row['nome_genitora'],
        );
    }
}

