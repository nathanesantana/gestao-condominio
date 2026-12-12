<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Morador;

/**
 * Contrato de persistência. O serviço depende desta abstração (DIP),
 * expondo apenas as operações realmente consumidas pela aplicação (ISP).
 */
interface MoradorRepository
{
    /**
     * @return Morador[]
     */
    public function paginar(int $limite, int $deslocamento): array;

    public function contar(): int;

    public function buscar(int $id): ?Morador;

    public function buscarPorCpf(string $cpf): ?Morador;

    public function criar(Morador $morador): Morador;

    /**
     * @return bool true quando o registro existia e foi alterado
     */
    public function atualizar(Morador $morador): bool;

    /**
     * @return bool true quando o registro existia e foi removido
     */
    public function remover(int $id): bool;
}

