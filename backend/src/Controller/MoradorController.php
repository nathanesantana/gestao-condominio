<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\MoradorPresenter;
use App\Http\Request;
use App\Http\Response;
use App\Service\MoradorService;

/**
 * Camada HTTP: traduz requisição em chamadas de serviço
 * e delega a serialização da resposta ao MoradorPresenter.
 */
final class MoradorController implements CrudController
{
    public function __construct(private readonly MoradorService $service)
    {
    }

    public function index(Request $request): Response
    {
        $pagina = $request->queryInt('pagina', 1);
        $porPagina = $request->queryInt('por_pagina', MoradorService::PADRAO_POR_PAGINA);

        return Response::json(
            MoradorPresenter::paginated($this->service->listarPaginado($pagina, $porPagina)),
        );
    }

    public function show(int $id): Response
    {
        return Response::json(['data' => MoradorPresenter::toArray($this->service->buscar($id))]);
    }

    public function store(Request $request): Response
    {
        $morador = $this->service->criar($request->json());

        return Response::json(
            ['data' => MoradorPresenter::toArray($morador)],
            201,
            ['Location' => '/moradores/' . $morador->id()],
        );
    }

    public function update(Request $request, int $id): Response
    {
        return Response::json(['data' => MoradorPresenter::toArray($this->service->atualizar($id, $request->json()))]);
    }

    public function destroy(int $id): Response
    {
        $this->service->remover($id);

        return Response::noContent();
    }
}

