<?php

declare(strict_types=1);

namespace App;

use App\Config\Config;
use App\Controller\MoradorController;
use App\Database\DatabaseDriver;
use App\Database\DatabaseDriverFactory;
use App\Domain\MoradorValidator;
use App\Http\Cors;
use App\Http\ErrorHandler;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use App\Repository\MoradorRepository;
use App\Repository\PdoMoradorRepository;
use App\Service\MoradorService;
use Throwable;

/**
 * Composition root: monta as dependências e orquestra o ciclo
 * requisição → roteamento → resposta.
 * Mapeamento de erros e rotas ficam em ErrorHandler e Routes.
 */
final class Bootstrap
{
    public function __construct(
        private readonly ErrorHandler $errorHandler = new ErrorHandler(),
        private readonly ?DatabaseDriver $databaseDriver = null,
    ) {
    }

    public function handle(): Response
    {
        $request = Request::fromGlobals();
        $corsHeaders = (new Cors(Config::corsAllowedOrigins()))->headersFor($request);

        try {
            $response = $request->method() === 'OPTIONS'
                ? Response::noContent() // resposta ao preflight do navegador
                : $this->router()->dispatch($request);
        } catch (Throwable $exception) {
            $response = $this->errorHandler->toResponse($exception);
        }

        return $response->withHeaders($corsHeaders);
    }

    private function router(): Router
    {
        $router = new Router();

        // A fábrica adia a criação do controller (e da conexão PDO) até que
        // uma rota de /moradores seja realmente despachada.
        Routes::register(
            $router,
            fn (): MoradorController => new MoradorController($this->moradorService()),
        );

        return $router;
    }

    private function moradorService(): MoradorService
    {
        return new MoradorService($this->moradorRepository(), new MoradorValidator());
    }

    private function moradorRepository(): MoradorRepository
    {
        $driver = $this->databaseDriver
            ?? DatabaseDriverFactory::default()->create(Config::dbDriver(), Config::dbParams());

        return new PdoMoradorRepository($driver->connect(), $driver->dialect());
    }
}
