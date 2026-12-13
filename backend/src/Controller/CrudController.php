<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Request;
use App\Http\Response;

/**
 * Contrato comum para controllers REST de recursos CRUD.
 * Permite registrar rotas de novos recursos em Routes::register() sem
 * duplicar mapeamentos nem alterar assinaturas (OCP).
 */
interface CrudController
{
    public function index(Request $request): Response;

    public function show(int $id): Response;

    public function store(Request $request): Response;

    public function update(Request $request, int $id): Response;

    public function destroy(int $id): Response;
}
