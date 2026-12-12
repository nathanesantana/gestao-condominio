<?php

declare(strict_types=1);

namespace App\Http;

use App\Domain\PaginaDePessoas;
use App\Domain\Pessoa;

/**
 * Converte entidades e resultados paginados no contrato JSON da API.
 * Fica na camada HTTP para que o domínio e o controller não definam
 * manualmente o formato de serialização.
 */
final class PessoaPresenter
{
    /**
     * @return array{id: int|null, nome: string, cpf: string, rg: string, nome_genitora: string}
     */
    public static function toArray(Pessoa $pessoa): array
    {
        return [
            'id' => $pessoa->id(),
            'nome' => $pessoa->nome(),
            'cpf' => $pessoa->cpf()->digitos(),
            'rg' => $pessoa->rg(),
            'nome_genitora' => $pessoa->nomeGenitora(),
        ];
    }

    /**
     * @return array{
     *   data: list<array{id: int|null, nome: string, cpf: string, rg: string, nome_genitora: string}>,
     *   meta: array{
     *     total: int,
     *     pagina: int,
     *     por_pagina: int,
     *     total_paginas: int,
     *     tem_anterior: bool,
     *     tem_proxima: bool
     *   }
     * }
     */
    public static function paginated(PaginaDePessoas $resultado): array
    {
        return [
            'data' => array_values(array_map(
                static fn (Pessoa $pessoa): array => self::toArray($pessoa),
                $resultado->itens(),
            )),
            'meta' => [
                'total' => $resultado->total(),
                'pagina' => $resultado->pagina(),
                'por_pagina' => $resultado->porPagina(),
                'total_paginas' => $resultado->totalPaginas(),
                'tem_anterior' => $resultado->temAnterior(),
                'tem_proxima' => $resultado->temProxima(),
            ],
        ];
    }
}
