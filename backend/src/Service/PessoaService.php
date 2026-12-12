<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Cpf;
use App\Domain\PaginaDePessoas;
use App\Domain\Pessoa;
use App\Domain\PessoaValidatorInterface;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Repository\PessoaRepository;

/**
 * Regras de negócio do cadastro de pessoas.
 * Não conhece HTTP (não lê $_POST, não monta JSON).
 */
final class PessoaService
{
    /** Mesma frase no 422 (pré-checagem) e no 409 (UNIQUE do banco). */
    public const MENSAGEM_CPF_DUPLICADO = 'Já existe uma pessoa cadastrada com este CPF.';

    public const PADRAO_POR_PAGINA = 10;

    public const LIMITE_MAXIMO_POR_PAGINA = 100;

    public function __construct(
        private readonly PessoaRepository $repository,
        private readonly PessoaValidatorInterface $validator,
    ) {
    }

    /**
     * @return Pessoa[]
     */
    public function listar(): array
    {
        return $this->repository->todos();
    }

    public function listarPaginado(int $pagina = 1, int $porPagina = self::PADRAO_POR_PAGINA): PaginaDePessoas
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

        return new PaginaDePessoas(
            $itens,
            $total,
            $paginaEfetiva,
            $porPaginaNormalizado,
            $totalPaginas,
        );
    }

    public function buscar(int $id): Pessoa
    {
        $pessoa = $this->repository->buscar($id);

        if ($pessoa === null) {
            throw new NotFoundException('Pessoa não encontrada.');
        }

        return $pessoa;
    }

    /**
     * @param array<string, mixed> $dados
     */
    public function criar(array $dados): Pessoa
    {
        $validados = $this->validar($dados, null);

        return $this->repository->criar($this->montar(null, $validados));
    }

    /**
     * @param array<string, mixed> $dados
     */
    public function atualizar(int $id, array $dados): Pessoa
    {
        // 404 antes de validar: recurso inexistente é o erro mais específico.
        $this->buscar($id);

        $pessoa = $this->montar($id, $this->validar($dados, $id));

        // O retorno bool cobre a corrida entre a leitura acima e a escrita.
        if (!$this->repository->atualizar($pessoa)) {
            throw new NotFoundException('Pessoa não encontrada.');
        }

        return $pessoa;
    }

    public function remover(int $id): void
    {
        if (!$this->repository->remover($id)) {
            throw new NotFoundException('Pessoa não encontrada.');
        }
    }

    /**
     * @param array<string, mixed> $dados
     * @return array<string, string>
     */
    private function validar(array $dados, ?int $idIgnorado): array
    {
        $resultado = $this->validator->validar($dados);

        // O CPF só pode ser comparado quando o próprio campo passou na validação
        // (assim o valor normalizado existe). Erros nos outros campos não impedem
        // a checagem: o usuário vê os dois problemas na mesma resposta.
        if (!isset($resultado->erros()['cpf']) && $this->cpfPertenceAOutraPessoa($resultado->dados()['cpf'], $idIgnorado)) {
            $resultado = $resultado->comErro('cpf', self::MENSAGEM_CPF_DUPLICADO);
        }

        if (!$resultado->valido()) {
            throw new ValidationException($resultado->erros());
        }

        return $resultado->dados();
    }

    private function cpfPertenceAOutraPessoa(string $cpf, ?int $idIgnorado): bool
    {
        $encontrada = $this->repository->buscarPorCpf($cpf);

        return $encontrada !== null && $encontrada->id() !== $idIgnorado;
    }

    /**
     * @param array<string, string> $dados
     */
    private function montar(?int $id, array $dados): Pessoa
    {
        return new Pessoa(
            $id,
            $dados['nome'],
            new Cpf($dados['cpf']),
            $dados['rg'],
            $dados['nome_genitora'],
        );
    }
}
