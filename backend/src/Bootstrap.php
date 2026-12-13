<?php

declare(strict_types=1);

namespace App;

use App\Config\Config;
use App\Controller\CrudController;
use App\Controller\MoradorController;
use App\Controller\UnidadeController;
use App\Database\DatabaseDriver;
use App\Database\DatabaseDriverFactory;
use App\Domain\MoradorValidator;
use App\Domain\UnidadeValidator;
use App\Http\Cors;
use App\Http\ErrorHandler;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use App\Repository\MoradorRepository;
use App\Repository\PdoMoradorRepository;
use App\Repository\PdoUnidadeRepository;
use App\Repository\UnidadeRepository;
use App\Service\MoradorService;
use App\Service\UnidadeService;
use PDO;
use Throwable;

/**
 * Composition root: monta as dependências e orquestra o ciclo
 * requisição → roteamento → resposta.
 * Mapeamento de erros e rotas ficam em ErrorHandler e Routes.
 */
final class Bootstrap
{
    private ?DatabaseDriver $resolvedDriver = null;
    private ?PDO $pdo = null;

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

        // As fábricas adiam a criação dos controllers (e da conexão PDO) até que
        // uma rota de /moradores ou /unidades seja realmente despachada.
        Routes::register($router, [
            '/moradores' => fn (): CrudController => new MoradorController($this->moradorService()),
            '/unidades' => fn (): CrudController => new UnidadeController($this->unidadeService()),
        ]);

        return $router;
    }

    private function moradorService(): MoradorService
    {
        return new MoradorService($this->moradorRepository(), new MoradorValidator());
    }

    private function unidadeService(): UnidadeService
    {
        return new UnidadeService(
            $this->unidadeRepository(),
            $this->moradorRepository(),
            new UnidadeValidator(),
        );
    }

    private function moradorRepository(): MoradorRepository
    {
        $driver = $this->driver();

        return new PdoMoradorRepository($this->connection($driver), $driver->dialect());
    }

    private function unidadeRepository(): UnidadeRepository
    {
        $driver = $this->driver();

        return new PdoUnidadeRepository($this->connection($driver), $driver->dialect());
    }

    private function driver(): DatabaseDriver
    {
        return $this->resolvedDriver ??= $this->databaseDriver
            ?? DatabaseDriverFactory::default()->create(Config::dbDriver(), Config::dbParams());
    }

    private function connection(DatabaseDriver $driver): PDO
    {
        return $this->pdo ??= $driver->connect();
    }
}
