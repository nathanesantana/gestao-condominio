<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Morador;
use App\Domain\PaginaDeUnidades;
use App\Domain\Unidade;
use App\Domain\UnidadeValidatorInterface;
use App\Exception\NotFoundException;
use App\Exception\UnidadeConflictException;
use App\Exception\ValidationException;
use App\Repository\MoradorRepository;
use App\Repository\UnidadeRepository;

/**
 * Regras de negócio do cadastro de unidades habitacionais.
 */
final class UnidadeService
{
    public const MENSAGEM_UNIDADE_DUPLICADA = UnidadeConflictException::MENSAGEM_PADRAO;

    public const MENSAGEM_MORADOR_INEXISTENTE = 'O morador responsável selecionado não foi encontrado.';

    public const PADRAO_POR_PAGINA = 10;

    public const LIMITE_MAXIMO_POR_PAGINA = 100;

    public function __construct(
        private readonly UnidadeRepository $repository,
        private readonly MoradorRepository $moradorRepository,
        private readonly UnidadeValidatorInterface $validator,
    ) {
    }

    public function listarPaginado(int $pagina = 1, int $porPagina = self::PADRAO_POR_PAGINA): PaginaDeUnidades
    {
        $porPaginaNormalizado = max(1, min(self::LIMITE_MAXIMO_POR_PAGINA, $porPagina));
        $paginaNormalizada = max(1, $pagina);

        $total = $this->repository->contar();
        $totalPaginas = max(1, (int) ceil($total / $porPaginaNormalizado));
        $paginaEfetiva = min($paginaNormalizada, $totalPaginas);
        $deslocamento = ($paginaEfetiva - 1) * $porPaginaNormalizado;

        $itens = $total === 0
            ? []
            : $this->repository->paginar($porPaginaNormalizado, $deslocamento);

        return new PaginaDeUnidades(
            $itens,
            $total,
            $paginaEfetiva,
            $porPaginaNormalizado,
            $totalPaginas,
        );
    }

    public function buscar(int $id): Unidade
    {
        $unidade = $this->repository->buscar($id);

        if ($unidade === null) {
            throw new NotFoundException('Unidade não encontrada.');
        }

        return $unidade;
    }

    /**
     * @param array<string, mixed> $dados
     */
    public function criar(array $dados): Unidade
    {
        [$validados, $morador] = $this->validar($dados, null);

        return $this->repository->criar($this->montar(null, $validados, $morador));
    }

    /**
     * @param array<string, mixed> $dados
     */
    public function atualizar(int $id, array $dados): Unidade
    {
        // 404 antes de validar: recurso inexistente é o erro mais específico.
        $this->buscar($id);

        [$validados, $morador] = $this->validar($dados, $id);
        $unidade = $this->montar($id, $validados, $morador);

        if (!$this->repository->atualizar($unidade)) {
            throw new NotFoundException('Unidade não encontrada.');
        }

        return $unidade;
    }

    public function remover(int $id): void
    {
        if (!$this->repository->remover($id)) {
            throw new NotFoundException('Unidade não encontrada.');
        }
    }

    /**
     * @param array<string, mixed> $dados
     * @return array{0: array<string, string>, 1: Morador}
     */
    private function validar(array $dados, ?int $idIgnorado): array
    {
        $resultado = $this->validator->validar($dados);
        $morador = null;

        if (!isset($resultado->erros()['id_morador'])) {
            $morador = $this->moradorRepository->buscar((int) $resultado->dados()['id_morador']);

            if ($morador === null) {
                $resultado = $resultado->comErro('id_morador', self::MENSAGEM_MORADOR_INEXISTENTE);
            }
        }

        if (
            !isset($resultado->erros()['bloco'])
            && !isset($resultado->erros()['numero_apartamento'])
            && $this->blocoEApartamentoPertencemAOutraUnidade(
                $resultado->dados()['bloco'],
                $resultado->dados()['numero_apartamento'],
                $idIgnorado,
            )
        ) {
            $resultado = $resultado->comErro('numero_apartamento', self::MENSAGEM_UNIDADE_DUPLICADA);
        }

        if (!$resultado->valido() || $morador === null) {
            throw new ValidationException($resultado->erros());
        }

        return [$resultado->dados(), $morador];
    }

    private function blocoEApartamentoPertencemAOutraUnidade(
        string $bloco,
        string $numeroApartamento,
        ?int $idIgnorado,
    ): bool {
        $encontrada = $this->repository->buscarPorBlocoEApartamento($bloco, $numeroApartamento);

        return $encontrada !== null && $encontrada->id() !== $idIgnorado;
    }

    /**
     * @param array<string, string> $dados
     */
    private function montar(?int $id, array $dados, Morador $morador): Unidade
    {
        return new Unidade(
            $id,
            $dados['bloco'],
            $dados['numero_apartamento'],
            (int) $dados['andar'],
            (int) $morador->id(),
            $morador->nome(),
        );
    }
}
