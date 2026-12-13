<?php

declare(strict_types=1);

namespace App\Repository;

use App\Database\SqlDialect;
use App\Database\SqliteDialect;
use App\Domain\Unidade;
use App\Exception\IntegrityConflictException;
use App\Exception\UnidadeConflictException;
use PDO;
use PDOException;

final class PdoUnidadeRepository implements UnidadeRepository
{
    private const SELECT_JOIN = 'SELECT u.id, u.bloco, u.numero_apartamento, u.andar, u.id_morador, m.nome AS nome_morador'
        . ' FROM unidades u'
        . ' INNER JOIN moradores m ON m.id = u.id_morador';

    public function __construct(
        private readonly PDO $pdo,
        private readonly SqlDialect $dialect = new SqliteDialect(),
    ) {
    }

    public function paginar(int $limite, int $deslocamento): array
    {
        $collation = $this->dialect->caseInsensitiveCollation();
        $statement = $this->pdo->prepare(
            self::SELECT_JOIN
            . ' ORDER BY u.bloco ' . $collation . ', u.numero_apartamento ' . $collation . ', u.id'
            . ' LIMIT :limite OFFSET :deslocamento',
        );
        $statement->bindValue(':limite', $limite, PDO::PARAM_INT);
        $statement->bindValue(':deslocamento', $deslocamento, PDO::PARAM_INT);
        $statement->execute();

        return array_map([$this, 'hydrate'], $statement->fetchAll());
    }

    public function contar(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM unidades')->fetchColumn();
    }

    public function buscar(int $id): ?Unidade
    {
        $statement = $this->pdo->prepare(self::SELECT_JOIN . ' WHERE u.id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    public function buscarPorBlocoEApartamento(string $bloco, string $numeroApartamento): ?Unidade
    {
        $statement = $this->pdo->prepare(
            self::SELECT_JOIN
            . ' WHERE LOWER(u.bloco) = LOWER(:bloco)'
            . '   AND LOWER(u.numero_apartamento) = LOWER(:numero_apartamento)',
        );
        $statement->execute([
            'bloco' => $bloco,
            'numero_apartamento' => $numeroApartamento,
        ]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    public function criar(Unidade $unidade): Unidade
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO unidades (bloco, numero_apartamento, andar, id_morador)'
            . ' VALUES (:bloco, :numero_apartamento, :andar, :id_morador)',
        );

        try {
            $statement->execute($this->toParameters($unidade));
        } catch (PDOException $exception) {
            $this->traduzirErroDePersistencia($exception);
        }

        $id = (int) $this->pdo->lastInsertId();

        if ($unidade->nomeMorador() !== null) {
            return $unidade->comId($id);
        }

        return $this->buscar($id) ?? $unidade->comId($id);
    }

    public function atualizar(Unidade $unidade): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE unidades
                SET bloco = :bloco,
                    numero_apartamento = :numero_apartamento,
                    andar = :andar,
                    id_morador = :id_morador,
                    atualizado_em = ' . $this->dialect->currentTimestampSql() . '
              WHERE id = :id',
        );

        try {
            $statement->execute($this->toParameters($unidade) + ['id' => $unidade->id()]);
        } catch (PDOException $exception) {
            $this->traduzirErroDePersistencia($exception);
        }

        return $statement->rowCount() > 0;
    }

    public function remover(int $id): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM unidades WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }

    private function traduzirErroDePersistencia(PDOException $exception): never
    {
        if ($this->dialect->isUniqueViolation($exception, ['bloco', 'apartamento'])) {
            throw new UnidadeConflictException(previous: $exception);
        }

        if ($this->dialect->isForeignKeyViolation($exception)) {
            throw new IntegrityConflictException(
                'O morador responsável informado não existe.',
                $exception,
            );
        }

        if ($this->dialect->isIntegrityViolation($exception)) {
            throw new IntegrityConflictException(previous: $exception);
        }

        throw $exception;
    }

    /**
     * @return array<string, int|string>
     */
    private function toParameters(Unidade $unidade): array
    {
        return [
            'bloco' => $unidade->bloco(),
            'numero_apartamento' => $unidade->numeroApartamento(),
            'andar' => $unidade->andar(),
            'id_morador' => $unidade->idMorador(),
        ];
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Unidade
    {
        return new Unidade(
            (int) $row['id'],
            (string) $row['bloco'],
            (string) $row['numero_apartamento'],
            (int) $row['andar'],
            (int) $row['id_morador'],
            isset($row['nome_morador']) ? (string) $row['nome_morador'] : null,
        );
    }
}
