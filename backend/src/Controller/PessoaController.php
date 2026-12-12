<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\PessoaPresenter;
use App\Http\Request;
use App\Http\Response;
use App\Service\PessoaService;

/**
 * Camada HTTP: traduz requisição em chamadas de serviço
 * e delega a serialização da resposta ao PessoaPresenter.
 */
final class PessoaController
{
    public function __construct(private readonly PessoaService $service)
    {
    }

    public function index(Request $request): Response
    {
        $pagina = $request->queryInt('pagina', 1);
        $porPagina = $request->queryInt('por_pagina', PessoaService::PADRAO_POR_PAGINA);

        return Response::json(
            PessoaPresenter::paginated($this->service->listarPaginado($pagina, $porPagina)),
        );
    }

    public function show(int $id): Response
    {
        return Response::json(['data' => PessoaPresenter::toArray($this->service->buscar($id))]);
    }

    public function store(Request $request): Response
    {
        $pessoa = $this->service->criar($request->json());

        return Response::json(
            ['data' => PessoaPresenter::toArray($pessoa)],
            201,
            ['Location' => '/pessoas/' . $pessoa->id()],
        );
    }

    public function update(Request $request, int $id): Response
    {
        return Response::json(['data' => PessoaPresenter::toArray($this->service->atualizar($id, $request->json()))]);
    }

    public function destroy(int $id): Response
    {
        $this->service->remover($id);

        return Response::noContent();
    }
}
