<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/autoload.php';

use App\Domain\Morador;
use App\Exception\CpfConflictException;
use App\Repository\MoradorRepository;

/**
 * A segunda implementação de MoradorRepository: a mesma coleção, sem SQL.
 *
 * Vive junto dos testes porque é um dublê, e existe para provar que as promessas
 * da interface não dependem do banco (LSP): paginar() ordena por nome sem
 * diferenciar maiúsculas (id como desempate) e CPF repetido lança CpfConflictException.
 */
final class MoradorRepositoryEmMemoria implements MoradorRepository
{
    /** @var array<int, Morador> */
    private array $moradores = [];

    private int $proximoId = 1;

    public function paginar(int $limite, int $deslocamento): array
    {
        return array_slice($this->ordenados(), $deslocamento, $limite);
    }

    public function contar(): int
    {
        return count($this->moradores);
    }

    public function buscar(int $id): ?Morador
    {
        return $this->moradores[$id] ?? null;
    }

    public function buscarPorCpf(string $cpf): ?Morador
    {
        foreach ($this->moradores as $morador) {
            if ($morador->cpf()->digitos() === $cpf) {
                return $morador;
            }
        }

        return null;
    }

    public function criar(Morador $morador): Morador
    {
        $this->recusarCpfRepetido($morador->cpf()->digitos());

        $gravado = $morador->comId($this->proximoId++);
        $this->moradores[(int) $gravado->id()] = $gravado;

        return $gravado;
    }

    public function atualizar(Morador $morador): bool
    {
        $id = (int) $morador->id();

        if (!isset($this->moradores[$id])) {
            return false;
        }

        $this->recusarCpfRepetido($morador->cpf()->digitos(), $id);
        $this->moradores[$id] = $morador;

        return true;
    }

    public function remover(int $id): bool
    {
        if (!isset($this->moradores[$id])) {
            return false;
        }

        unset($this->moradores[$id]);

        return true;
    }

    /**
     * @return Morador[]
     */
    private function ordenados(): array
    {
        $moradores = array_values($this->moradores);

        usort($moradores, static function (Morador $a, Morador $b): int {
            $porNome = strcasecmp($a->nome(), $b->nome());

            return $porNome !== 0 ? $porNome : (int) $a->id() <=> (int) $b->id();
        });

        return $moradores;
    }

    private function recusarCpfRepetido(string $cpf, int $ignorarId = 0): void
    {
        $existente = $this->buscarPorCpf($cpf);

        if ($existente !== null && (int) $existente->id() !== $ignorarId) {
            throw new CpfConflictException();
        }
    }
}
