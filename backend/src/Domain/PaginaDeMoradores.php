<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Resultado imutável de uma listagem paginada de moradores.
 */
final class PaginaDeMoradores
{
    /**
     * @param Morador[] $itens
     */
    public function __construct(
        private readonly array $itens,
        private readonly int $total,
        private readonly int $pagina,
        private readonly int $porPagina,
        private readonly int $totalPaginas,
    ) {
    }

    /**
     * @return Morador[]
     */
    public function itens(): array
    {
        return $this->itens;
    }

    public function total(): int
    {
        return $this->total;
    }

    public function pagina(): int
    {
        return $this->pagina;
    }

    public function porPagina(): int
    {
        return $this->porPagina;
    }

    public function totalPaginas(): int
    {
        return $this->totalPaginas;
    }

    public function temAnterior(): bool
    {
        return $this->pagina > 1;
    }

    public function temProxima(): bool
    {
        return $this->pagina < $this->totalPaginas;
    }
}

