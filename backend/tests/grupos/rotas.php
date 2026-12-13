<?php

declare(strict_types=1);

use App\Domain\Cpf;
use App\Domain\Morador;
use App\Domain\PaginaDeMoradores;
use App\Exception\HttpException;
use App\Http\MoradorPresenter;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use App\Routes;

/**
 * O roteador e a tabela de rotas, sem servidor HTTP.
 *
 * Dois pontos fixados aqui: (1) {id:int} recusa valor não numérico antes de
 * qualquer consulta; (2) o controller é uma fábrica, então /health e 404 não
 * constroem o controller nem abrem conexão com o banco.
 */

function pedidoDeTeste(string $metodo, string $caminho): Request
{
    $_SERVER['REQUEST_METHOD'] = $metodo;
    $_SERVER['REQUEST_URI'] = $caminho;
    $_SERVER['CONTENT_TYPE'] = 'application/json';

    return Request::fromGlobals();
}

function testeRotas(): int
{
    $casos = 0;
    $construcoes = 0;

    $router = new Router();

    Routes::register($router, [
        '/moradores' => static function () use (&$construcoes): never {
            $construcoes++;

            throw new RuntimeException('a fábrica não deveria ser chamada');
        },
        '/unidades' => static function () use (&$construcoes): never {
            $construcoes++;

            throw new RuntimeException('fábrica de unidades chamada');
        },
    ]);

    $health = $router->dispatch(pedidoDeTeste('GET', '/health'));
    afirmarIgual(200, $health->status, '/health responde 200');
    $casos++;
    afirmarIgual(0, $construcoes, '/health não constrói o controller nem abre PDO');
    $casos++;

    $ausente = capturar(static fn (): Response => $router->dispatch(pedidoDeTeste('GET', '/moradores/abc')));
    afirmar(
        'id não numérico não casa com {id:int}',
        $ausente instanceof HttpException
            && $ausente->status() === 404
            && $ausente->errorCode() === 'route_not_found',
        'recebi ' . $ausente::class,
    );
    $casos++;
    afirmarIgual(0, $construcoes, 'e o controller segue sem ser construído');
    $casos++;

    $disparou = capturar(static fn (): Response => $router->dispatch(pedidoDeTeste('GET', '/moradores')));
    afirmar(
        'a fábrica é chamada quando a rota casa',
        $disparou instanceof RuntimeException,
        'recebi ' . $disparou::class,
    );
    $casos++;
    afirmarIgual(1, $construcoes, 'uma única vez por requisição');
    $casos++;

    $disparouUnidade = capturar(static fn (): Response => $router->dispatch(pedidoDeTeste('GET', '/unidades')));
    afirmar(
        'Routes::register aceita múltiplos recursos via mapa sem alterar assinatura',
        $disparouUnidade instanceof RuntimeException && $disparouUnidade->getMessage() === 'fábrica de unidades chamada',
    );
    $casos++;

    $tipoInvalido = capturar(static function (): void {
        (new Router())->get('/x/{id:uuid}', static fn (): Response => Response::json([]));
    });
    afirmar(
        'tipo de parâmetro desconhecido falha no registro da rota',
        $tipoInvalido instanceof InvalidArgumentException,
        'recebi ' . $tipoInvalido::class,
    );
    $casos++;

    $comQuery = pedidoDeTeste('GET', '/moradores?pagina=2&por_pagina=5');
    afirmarIgual('/moradores', $comQuery->path(), 'path ignora a query string');
    $casos++;
    afirmarIgual('2', $comQuery->query('pagina'), 'lê parâmetro pagina da query string');
    $casos++;
    afirmarIgual('5', $comQuery->query('por_pagina'), 'lê parâmetro por_pagina da query string');
    $casos++;
    afirmarIgual('padrao', $comQuery->query('inexistente', 'padrao'), 'devolve padrão quando parâmetro não existe');
    $casos++;
    afirmarIgual(2, $comQuery->queryInt('pagina', 1), 'queryInt lê inteiro positivo válido');
    $casos++;
    afirmarIgual(10, $comQuery->queryInt('inexistente', 10), 'queryInt devolve padrão quando ausente');
    $casos++;

    $queryInvalida = pedidoDeTeste('GET', '/moradores?pagina=abc&por_pagina=0');
    afirmarIgual(1, $queryInvalida->queryInt('pagina', 1), 'queryInt ignora texto não numérico');
    $casos++;
    afirmarIgual(10, $queryInvalida->queryInt('por_pagina', 10), 'queryInt ignora zero');
    $casos++;

    $apresentado = MoradorPresenter::paginated(new PaginaDeMoradores(
        [new Morador(1, 'Maria da Silva', new Cpf('111.444.777-35'), 'MG-1', 'Ana')],
        12,
        2,
        5,
        3,
    ));
    afirmarIgual(
        [
            'total' => 12,
            'pagina' => 2,
            'por_pagina' => 5,
            'total_paginas' => 3,
            'tem_anterior' => true,
            'tem_proxima' => true,
        ],
        $apresentado['meta'],
        'MoradorPresenter::paginated centraliza o formato JSON de meta',
    );
    $casos++;
    afirmarIgual('11144477735', $apresentado['data'][0]['cpf'], 'MoradorPresenter::paginated serializa os itens em data');
    $casos++;

    unset($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI'], $_SERVER['CONTENT_TYPE']);

    return $casos;
}
