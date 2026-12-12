<?php

declare(strict_types=1);

use App\Domain\MoradorValidator;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Repository\MoradorRepository;
use App\Service\MoradorService;

/**
 * O serviço testado com o dublê de repositório: regra de negócio sem banco.
 * @return array{0: MoradorRepository, 1: MoradorService}
 */
function servicoDeTeste(): array
{
    $repositorio = new MoradorRepositoryEmMemoria();

    return [$repositorio, new MoradorService($repositorio, new MoradorValidator())];
}

function testeServico(): int
{
    $casos = 0;
    [$repositorio, $servico] = servicoDeTeste();

    afirmarIgual([], $servico->listarPaginado()->itens(), 'lista vazia quando não há ninguém');
    $casos++;

    $maria = $servico->criar(dadosValidos());
    afirmarIgual(
        [1, 'Maria da Silva', '11144477735'],
        [$maria->id(), $maria->nome(), $maria->cpf()->digitos()],
        'criar grava e devolve o morador com id e CPF normalizados',
    );
    $casos++;
    afirmarIgual(1, $servico->listarPaginado()->total(), 'e o morador passa a aparecer na lista');
    $casos++;

    $duplicado = capturar(static fn () => $servico->criar(dadosValidos(['nome' => 'Outro Morador'])));
    afirmar('CPF repetido vira ValidationException', $duplicado instanceof ValidationException);
    $casos++;
    afirmarIgual(
        ['cpf' => 'Já existe um morador cadastrado com este CPF.'],
        $duplicado instanceof ValidationException ? $duplicado->fields() : [],
        'com a mensagem no campo cpf',
    );
    $casos++;
    afirmarIgual(1, $servico->listarPaginado()->total(), 'e nada é gravado na tentativa repetida');
    $casos++;

    // O CPF repetido é um erro do campo cpf; os outros campos errados não
    // escondem esse erro nem são escondidos por ele.
    $doisProblemas = capturar(static fn () => $servico->criar(
        dadosValidos(['nome' => '', 'rg' => '1']),
    ));
    afirmar(
        'CPF repetido e campos inválidos chegam juntos',
        $doisProblemas instanceof ValidationException
            && isset(
                $doisProblemas->fields()['nome'],
                $doisProblemas->fields()['rg'],
                $doisProblemas->fields()['cpf'],
            ),
    );
    $casos++;
    afirmarIgual(
        ['nome', 'rg', 'cpf'],
        $doisProblemas instanceof ValidationException ? array_keys($doisProblemas->fields()) : [],
        'e os três erros apontam os três campos',
    );
    $casos++;

    $invalido = capturar(static fn () => $servico->criar(
        ['nome' => '', 'cpf' => '', 'rg' => '', 'nome_genitora' => ''],
    ));
    afirmar('dados inválidos viram ValidationException', $invalido instanceof ValidationException);
    $casos++;
    afirmarIgual(
        ['nome', 'cpf', 'rg', 'nome_genitora'],
        $invalido instanceof ValidationException ? array_keys($invalido->fields()) : [],
        'com um erro por campo',
    );
    $casos++;

    afirmarIgual('Maria da Silva', $servico->buscar(1)->nome(), 'buscar devolve o morador pelo id');
    $casos++;
    $ausente = capturar(static fn () => $servico->buscar(99));
    afirmar('buscar id ausente vira NotFoundException', $ausente instanceof NotFoundException);
    $casos++;

    $antesDaValidacao = capturar(static fn () => $servico->atualizar(99, ['nome' => '']));
    afirmar(
        'atualizar id ausente responde 404 antes de reclamar dos campos',
        $antesDaValidacao instanceof NotFoundException,
    );
    $casos++;

    $alterado = $servico->atualizar(1, dadosValidos(['nome' => 'Maria Santos']));
    afirmarIgual('Maria Santos', $alterado->nome(), 'atualizar devolve o morador com o nome novo');
    $casos++;
    afirmarIgual(
        'Maria Santos',
        $repositorio->buscar(1)?->nome() ?? '',
        'e o mesmo CPF com nome novo é gravado no repositório',
    );
    $casos++;

    $ana = $servico->criar(dadosValidos(['nome' => 'Ana Clara', 'cpf' => '529.982.247-25']));
    $roubo = capturar(static fn () => $servico->atualizar(
        (int) $ana->id(),
        dadosValidos(['nome' => 'Ana Clara', 'cpf' => '111.444.777-35']),
    ));
    afirmar(
        'atualizar com o CPF de outro morador é recusado no campo cpf',
        $roubo instanceof ValidationException && isset($roubo->fields()['cpf']),
    );
    $casos++;
    afirmarIgual(
        '52998224725',
        $repositorio->buscar((int) $ana->id())?->cpf()->digitos() ?? '',
        'e o CPF do morador continua o original',
    );
    $casos++;

    $removerAusente = capturar(static fn () => $servico->remover(99));
    afirmar('remover id ausente vira NotFoundException', $removerAusente instanceof NotFoundException);
    $casos++;
    $servico->remover(1);
    afirmarIgual(1, $servico->listarPaginado()->total(), 'remover tira o morador da coleção');
    $casos++;

    // Paginação: coleção vazia, fatiamento, limites e ajuste de página além do total.
    [, $servicoPaginado] = servicoDeTeste();

    $vazia = $servicoPaginado->listarPaginado(1, 10);
    afirmarIgual([], $vazia->itens(), 'listarPaginado em coleção vazia devolve lista vazia');
    $casos++;
    afirmarIgual(
        [0, 1, 10, 1, false, false],
        [$vazia->total(), $vazia->pagina(), $vazia->porPagina(), $vazia->totalPaginas(), $vazia->temAnterior(), $vazia->temProxima()],
        'metadados da página vazia',
    );
    $casos++;

    $servicoPaginado->criar(dadosValidos(['nome' => 'Carlos Souza', 'cpf' => '111.444.777-35']));
    $servicoPaginado->criar(dadosValidos(['nome' => 'Ana Beatriz', 'cpf' => '529.982.247-25']));
    $servicoPaginado->criar(dadosValidos(['nome' => 'Bruno Costa', 'cpf' => '123.456.789-09']));
    $servicoPaginado->criar(dadosValidos(['nome' => 'Daniela Lima', 'cpf' => '390.533.447-05']));
    $servicoPaginado->criar(dadosValidos(['nome' => 'Eduardo Silva', 'cpf' => '987.654.321-00']));

    $primeira = $servicoPaginado->listarPaginado(1, 2);
    afirmarIgual(
        ['Ana Beatriz', 'Bruno Costa'],
        array_map(static fn ($morador): string => $morador->nome(), $primeira->itens()),
        'página 1 com 2 itens devolve os dois primeiros em ordem alfabética',
    );
    $casos++;
    afirmarIgual(
        [5, 1, 2, 3, false, true],
        [$primeira->total(), $primeira->pagina(), $primeira->porPagina(), $primeira->totalPaginas(), $primeira->temAnterior(), $primeira->temProxima()],
        'metadados da primeira página',
    );
    $casos++;

    $meio = $servicoPaginado->listarPaginado(2, 2);
    afirmarIgual(
        ['Carlos Souza', 'Daniela Lima'],
        array_map(static fn ($morador): string => $morador->nome(), $meio->itens()),
        'página 2 devolve os itens do meio',
    );
    $casos++;
    afirmar(
        'página do meio tem anterior e próxima',
        $meio->temAnterior() === true && $meio->temProxima() === true,
    );
    $casos++;

    $alem = $servicoPaginado->listarPaginado(99, 2);
    afirmarIgual(3, $alem->pagina(), 'página além do total é ajustada para a última página');
    $casos++;
    afirmarIgual(
        ['Eduardo Silva'],
        array_map(static fn ($morador): string => $morador->nome(), $alem->itens()),
        'e devolve os itens da última página',
    );
    $casos++;

    $limitado = $servicoPaginado->listarPaginado(0, 500);
    afirmarIgual(
        [1, MoradorService::LIMITE_MAXIMO_POR_PAGINA],
        [$limitado->pagina(), $limitado->porPagina()],
        'normaliza página menor que 1 e limita por_pagina ao máximo permitido',
    );
    $casos++;

    return $casos;
}
