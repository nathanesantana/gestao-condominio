<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Entidade de domínio de unidade habitacional: não conhece HTTP nem banco.
 */
final class Unidade
{
    public function __construct(
        private readonly ?int $id,
        private readonly string $bloco,
        private readonly string $numeroApartamento,
        private readonly int $andar,
        private readonly int $idMorador,
        private readonly ?string $nomeMorador = null,
    ) {
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function bloco(): string
    {
        return $this->bloco;
    }

    public function numeroApartamento(): string
    {
        return $this->numeroApartamento;
    }

    public function andar(): int
    {
        return $this->andar;
    }

    public function idMorador(): int
    {
        return $this->idMorador;
    }

    public function nomeMorador(): ?string
    {
        return $this->nomeMorador;
    }

    public function comId(int $id): self
    {
        return new self(
            $id,
            $this->bloco,
            $this->numeroApartamento,
            $this->andar,
            $this->idMorador,
            $this->nomeMorador,
        );
    }

    public function comNomeMorador(?string $nomeMorador): self
    {
        return new self(
            $this->id,
            $this->bloco,
            $this->numeroApartamento,
            $this->andar,
            $this->idMorador,
            $nomeMorador,
        );
    }
}
