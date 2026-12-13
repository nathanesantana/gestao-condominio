<?php

declare(strict_types=1);

namespace App\Http;

use App\Domain\PaginaDeUnidades;
use App\Domain\Unidade;

/**
 * Converte unidades habitacionais e resultados paginados no contrato JSON da API.
 */
final class UnidadePresenter
{
    /**
     * @return array{
     *   id: int|null,
     *   bloco: string,
     *   numero_apartamento: string,
     *   andar: int,
     *   id_morador: int,
     *   nome_morador: string|null
     * }
     */
    public static function toArray(Unidade $unidade): array
    {
        return [
            'id' => $unidade->id(),
            'bloco' => $unidade->bloco(),
            'numero_apartamento' => $unidade->numeroApartamento(),
            'andar' => $unidade->andar(),
            'id_morador' => $unidade->idMorador(),
            'nome_morador' => $unidade->nomeMorador(),
        ];
    }

    /**
     * @return array{
     *   data: list<array{
     *     id: int|null,
     *     bloco: string,
     *     numero_apartamento: string,
     *     andar: int,
     *     id_morador: int,
     *     nome_morador: string|null
     *   }>,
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
    public static function paginated(PaginaDeUnidades $resultado): array
    {
        return [
            'data' => array_values(array_map(
                static fn (Unidade $unidade): array => self::toArray($unidade),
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
