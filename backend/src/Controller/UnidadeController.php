<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Request;
use App\Http\Response;
use App\Http\UnidadePresenter;
use App\Service\UnidadeService;

/**
 * Camada HTTP para unidades habitacionais.
 */
final class UnidadeController implements CrudController
{
    public function __construct(private readonly UnidadeService $service)
    {
    }

    public function index(Request $request): Response
    {
        $pagina = $request->queryInt('pagina', 1);
        $porPagina = $request->queryInt('por_pagina', UnidadeService::PADRAO_POR_PAGINA);

        return Response::json(
            UnidadePresenter::paginated($this->service->listarPaginado($pagina, $porPagina)),
        );
    }

    public function show(int $id): Response
    {
        return Response::json(['data' => UnidadePresenter::toArray($this->service->buscar($id))]);
    }

    public function store(Request $request): Response
    {
        $unidade = $this->service->criar($request->json());

        return Response::json(
            ['data' => UnidadePresenter::toArray($unidade)],
            201,
            ['Location' => '/unidades/' . $unidade->id()],
        );
    }

    public function update(Request $request, int $id): Response
    {
        return Response::json(['data' => UnidadePresenter::toArray($this->service->atualizar($id, $request->json()))]);
    }

    public function destroy(int $id): Response
    {
        $this->service->remover($id);

        return Response::noContent();
    }
}
