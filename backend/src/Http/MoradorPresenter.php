<?php

declare(strict_types=1);

namespace App\Http;

use App\Domain\Morador;
use App\Domain\PaginaDeMoradores;

/**
 * Converte entidades e resultados paginados no contrato JSON da API.
 * Fica na camada HTTP para que o domínio e o controller não definam
 * manualmente o formato de serialização.
 */
final class MoradorPresenter
{
    /**
     * @return array{id: int|null, nome: string, cpf: string, rg: string, nome_genitora: string}
     */
    public static function toArray(Morador $morador): array
    {
        return [
            'id' => $morador->id(),
            'nome' => $morador->nome(),
            'cpf' => $morador->cpf()->digitos(),
            'rg' => $morador->rg(),
            'nome_genitora' => $morador->nomeGenitora(),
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
    public static function paginated(PaginaDeMoradores $resultado): array
    {
        return [
            'data' => array_values(array_map(
                static fn (Morador $morador): array => self::toArray($morador),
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

