<?php

declare(strict_types=1);

namespace App\Repository;

use App\Database\SqlDialect;
use App\Database\SqliteDialect;
use App\Domain\Cpf;
use App\Domain\Pessoa;
use App\Exception\CpfConflictException;
use App\Exception\IntegrityConflictException;
use PDO;
use PDOException;

final class PdoPessoaRepository implements PessoaRepository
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
            . ' FROM pessoas ORDER BY ' . $this->dialect->orderByNome()
            . ' LIMIT :limite OFFSET :deslocamento',
        );
        $statement->bindValue(':limite', $limite, PDO::PARAM_INT);
        $statement->bindValue(':deslocamento', $deslocamento, PDO::PARAM_INT);
        $statement->execute();

        return array_map([$this, 'hydrate'], $statement->fetchAll());
    }

    public function contar(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM pessoas')->fetchColumn();
    }

    public function buscar(int $id): ?Pessoa
    {
        $statement = $this->pdo->prepare('SELECT ' . self::COLUMNS . ' FROM pessoas WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    public function buscarPorCpf(string $cpf): ?Pessoa
    {
        $statement = $this->pdo->prepare('SELECT ' . self::COLUMNS . ' FROM pessoas WHERE cpf = :cpf');
        $statement->execute(['cpf' => $cpf]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    public function criar(Pessoa $pessoa): Pessoa
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO pessoas (nome, cpf, rg, nome_genitora) VALUES (:nome, :cpf, :rg, :nome_genitora)',
        );

        try {
            $statement->execute($this->toParameters($pessoa));
        } catch (PDOException $exception) {
            $this->traduzirErroDePersistencia($exception);
        }

        return $pessoa->comId((int) $this->pdo->lastInsertId());
    }

    public function atualizar(Pessoa $pessoa): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE pessoas
                SET nome = :nome,
                    cpf = :cpf,
                    rg = :rg,
                    nome_genitora = :nome_genitora,
                    atualizado_em = ' . $this->dialect->currentTimestampSql() . '
              WHERE id = :id',
        );

        try {
            $statement->execute($this->toParameters($pessoa) + ['id' => $pessoa->id()]);
        } catch (PDOException $exception) {
            $this->traduzirErroDePersistencia($exception);
        }

        return $statement->rowCount() > 0;
    }

    public function remover(int $id): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM pessoas WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }

    private function traduzirErroDePersistencia(PDOException $exception): never
    {
        if ($this->dialect->isCpfUniqueViolation($exception)) {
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
    private function toParameters(Pessoa $pessoa): array
    {
        return [
            'nome' => $pessoa->nome(),
            'cpf' => $pessoa->cpf()->digitos(),
            'rg' => $pessoa->rg(),
            'nome_genitora' => $pessoa->nomeGenitora(),
        ];
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Pessoa
    {
        return new Pessoa(
            (int) $row['id'],
            (string) $row['nome'],
            new Cpf((string) $row['cpf']),
            (string) $row['rg'],
            (string) $row['nome_genitora'],
        );
    }
}
