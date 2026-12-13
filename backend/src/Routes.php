<?php

declare(strict_types=1);

namespace App;

use App\Controller\CrudController;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;

/**
 * Tabela de rotas da API.
 * Aberta para registrar qualquer recurso CRUD via mapa "/caminho" => fábrica
 * sem alterar assinaturas ou duplicar verbos REST (OCP).
 *
 * Os controllers entram como fábricas (callable): só são construídos quando uma
 * rota correspondente casa. /health e caminhos inexistentes não abrem conexão
 * com o banco.
 */
final class Routes
{
    /**
     * @param array<string, callable(): CrudController> $recursos
     */
    public static function register(Router $router, array $recursos): void
    {
        $router->get('/health', static fn (): Response => Response::json(['status' => 'ok']));

        foreach ($recursos as $caminho => $controller) {
            self::registerCrud($router, $caminho, $controller);
        }
    }

    /**
     * @param callable(): CrudController $controller
     */
    public static function registerCrud(Router $router, string $caminhoBase, callable $controller): void
    {
        $base = '/' . trim($caminhoBase, '/');

        $router->get($base, static fn (Request $request): Response => $controller()->index($request));
        $router->post($base, static fn (Request $request): Response => $controller()->store($request));

        $router->get(
            $base . '/{id:int}',
            static fn (Request $request, array $params): Response => $controller()->show((int) $params['id']),
        );
        $router->put(
            $base . '/{id:int}',
            static fn (Request $request, array $params): Response => $controller()->update($request, (int) $params['id']),
        );
        $router->delete(
            $base . '/{id:int}',
            static fn (Request $request, array $params): Response => $controller()->destroy((int) $params['id']),
        );
    }
}
