<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/autoload.php';

use App\Domain\Unidade;
use App\Exception\IntegrityConflictException;
use App\Exception\UnidadeConflictException;
use App\Repository\MoradorRepository;
use App\Repository\UnidadeRepository;

/**
 * Dublê em memória de UnidadeRepository para testar regras e contrato sem SQL (LSP).
 */
final class UnidadeRepositoryEmMemoria implements UnidadeRepository
{
    /** @var array<int, Unidade> */
    private array $unidades = [];

    private int $proximoId = 1;

    public function __construct(private readonly MoradorRepository $moradores)
    {
    }

    public function paginar(int $limite, int $deslocamento): array
    {
        return array_slice($this->ordenadas(), $deslocamento, $limite);
    }

    public function contar(): int
    {
        return count($this->unidades);
    }

    public function buscar(int $id): ?Unidade
    {
        if (!isset($this->unidades[$id])) {
            return null;
        }

        return $this->comNomeDoMorador($this->unidades[$id]);
    }

    public function buscarPorBlocoEApartamento(string $bloco, string $numeroApartamento): ?Unidade
    {
        foreach ($this->unidades as $unidade) {
            if (
                strcasecmp($unidade->bloco(), $bloco) === 0
                && strcasecmp($unidade->numeroApartamento(), $numeroApartamento) === 0
            ) {
                return $this->comNomeDoMorador($unidade);
            }
        }

        return null;
    }

    public function criar(Unidade $unidade): Unidade
    {
        $morador = $this->moradores->buscar($unidade->idMorador());

        if ($morador === null) {
            throw new IntegrityConflictException('O morador responsável informado não existe.');
        }

        $this->recusarDuplicidade($unidade->bloco(), $unidade->numeroApartamento());

        $gravada = $unidade->comId($this->proximoId++)->comNomeMorador($morador->nome());
        $this->unidades[(int) $gravada->id()] = $gravada;

        return $gravada;
    }

    public function atualizar(Unidade $unidade): bool
    {
        $id = (int) $unidade->id();

        if (!isset($this->unidades[$id])) {
            return false;
        }

        $morador = $this->moradores->buscar($unidade->idMorador());

        if ($morador === null) {
            throw new IntegrityConflictException('O morador responsável informado não existe.');
        }

        $this->recusarDuplicidade($unidade->bloco(), $unidade->numeroApartamento(), $id);
        $this->unidades[$id] = $unidade->comNomeMorador($morador->nome());

        return true;
    }

    public function remover(int $id): bool
    {
        if (!isset($this->unidades[$id])) {
            return false;
        }

        unset($this->unidades[$id]);

        return true;
    }

    /**
     * @return Unidade[]
     */
    private function ordenadas(): array
    {
        $lista = array_map([$this, 'comNomeDoMorador'], array_values($this->unidades));

        usort($lista, static function (Unidade $a, Unidade $b): int {
            $porBloco = strcasecmp($a->bloco(), $b->bloco());
            if ($porBloco !== 0) {
                return $porBloco;
            }

            $porApto = strcasecmp($a->numeroApartamento(), $b->numeroApartamento());
            if ($porApto !== 0) {
                return $porApto;
            }

            return (int) $a->id() <=> (int) $b->id();
        });

        return $lista;
    }

    private function comNomeDoMorador(Unidade $unidade): Unidade
    {
        $morador = $this->moradores->buscar($unidade->idMorador());

        return $unidade->comNomeMorador($morador?->nome());
    }

    private function recusarDuplicidade(string $bloco, string $numeroApartamento, int $ignorarId = 0): void
    {
        $existente = $this->buscarPorBlocoEApartamento($bloco, $numeroApartamento);

        if ($existente !== null && (int) $existente->id() !== $ignorarId) {
            throw new UnidadeConflictException();
        }
    }
}
