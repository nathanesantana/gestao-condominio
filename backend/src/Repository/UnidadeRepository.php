<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Unidade;

/**
 * Contrato de persistência de unidades habitacionais (DIP / ISP).
 */
interface UnidadeRepository
{
    /**
     * @return Unidade[]
     */
    public function paginar(int $limite, int $deslocamento): array;

    public function contar(): int;

    public function buscar(int $id): ?Unidade;

    public function buscarPorBlocoEApartamento(string $bloco, string $numeroApartamento): ?Unidade;

    public function criar(Unidade $unidade): Unidade;

    public function atualizar(Unidade $unidade): bool;

    public function remover(int $id): bool;
}
