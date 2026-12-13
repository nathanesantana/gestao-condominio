<?php

declare(strict_types=1);

use App\Database\MysqlDialect;
use App\Database\SqliteDialect;
use App\Domain\Cpf;
use App\Domain\Morador;
use App\Domain\Unidade;
use App\Domain\UnidadeValidator;
use App\Exception\IntegrityConflictException;
use App\Exception\NotFoundException;
use App\Exception\UnidadeConflictException;
use App\Exception\ValidationException;
use App\Http\ErrorHandler;
use App\Http\UnidadePresenter;
use App\Repository\MoradorRepository;
use App\Repository\PdoMoradorRepository;
use App\Repository\PdoUnidadeRepository;
use App\Repository\UnidadeRepository;
use App\Service\UnidadeService;

function testeUnidades(): int
{
    $casos = 0;
    $validador = new UnidadeValidator();

    // Validação de campos da unidade
    $valida = $validador->validar([
        'bloco' => '  Bloco   A ',
        'numero_apartamento' => '102',
        'andar' => 0,
        'id_morador' => 5,
    ]);
    afirmarIgual(true, $valida->valido(), 'aceita unidade válida inclusive andar 0 (térreo)');
    $casos++;
    afirmarIgual('Bloco A', $valida->dados()['bloco'], 'normaliza espaços no bloco');
    $casos++;

    $recusas = [
        'bloco vazio' => [['bloco' => ''], 'bloco', 'O bloco é obrigatório.'],
        'bloco longo' => [['bloco' => str_repeat('A', 21)], 'bloco', 'O bloco deve ter no máximo 20 caracteres.'],
        'apartamento vazio' => [['numero_apartamento' => ''], 'numero_apartamento', 'O número do apartamento é obrigatório.'],
        'andar vazio' => [['andar' => ''], 'andar', 'O andar é obrigatório.'],
        'andar negativo' => [['andar' => -1], 'andar', 'O andar deve ser um número inteiro não negativo.'],
        'andar decimal' => [['andar' => '1.5'], 'andar', 'O andar deve ser um número inteiro não negativo.'],
        'morador vazio' => [['id_morador' => ''], 'id_morador', 'Selecione um morador responsável.'],
        'morador zero' => [['id_morador' => 0], 'id_morador', 'O morador responsável informado é inválido.'],
    ];

    $base = ['bloco' => 'Bloco A', 'numero_apartamento' => '102', 'andar' => 1, 'id_morador' => 1];

    foreach ($recusas as $descricao => [$troca, $campo, $mensagem]) {
        $erros = $validador->validar($troca + $base)->erros();
        afirmarIgual($mensagem, $erros[$campo] ?? '', "recusa $descricao com a mensagem certa");
        $casos++;
    }

    // Regras de negócio no UnidadeService (1:N, FK, unicidade bloco+apto, paginação)
    $moradores = new MoradorRepositoryEmMemoria();
    $unidades = new UnidadeRepositoryEmMemoria($moradores);
    $servico = new UnidadeService($unidades, $moradores, $validador);

    $ana = $moradores->criar(new Morador(null, 'Ana Clara', new Cpf('111.444.777-35'), 'MG-1', 'Helena'));
    $bruno = $moradores->criar(new Morador(null, 'Bruno Costa', new Cpf('529.982.247-25'), 'SP-2', 'Carla'));

    $u1 = $servico->criar([
        'bloco' => 'Bloco A',
        'numero_apartamento' => '101',
        'andar' => 1,
        'id_morador' => $ana->id(),
    ]);
    $u2 = $servico->criar([
        'bloco' => 'Bloco A',
        'numero_apartamento' => '102',
        'andar' => 1,
        'id_morador' => $ana->id(),
    ]);
    $servico->criar([
        'bloco' => 'Bloco B',
        'numero_apartamento' => '201',
        'andar' => 2,
        'id_morador' => $bruno->id(),
    ]);

    afirmarIgual('Ana Clara', $u1->nomeMorador(), 'criar já preenche nome_morador do responsável');
    $casos++;
    afirmarIgual(3, $servico->listarPaginado()->total(), 'um mesmo morador pode ser responsável por várias unidades (1:N)');
    $casos++;

    $duplicada = capturar(static fn () => $servico->criar([
        'bloco' => 'bloco a',
        'numero_apartamento' => '102',
        'andar' => 1,
        'id_morador' => $bruno->id(),
    ]));
    afirmar(
        'recusa bloco + apartamento duplicados (sem diferenciar caixa)',
        $duplicada instanceof ValidationException
            && ($duplicada->fields()['numero_apartamento'] ?? '') === UnidadeService::MENSAGEM_UNIDADE_DUPLICADA,
    );
    $casos++;

    $blocoInvalido = capturar(static fn () => $servico->criar([
        'bloco' => '',
        'numero_apartamento' => '102',
        'andar' => 1,
        'id_morador' => $bruno->id(),
    ]));
    afirmar(
        'quando bloco falha na validação, não acusa duplicidade de apartamento',
        $blocoInvalido instanceof ValidationException
            && isset($blocoInvalido->fields()['bloco'])
            && !isset($blocoInvalido->fields()['numero_apartamento']),
    );
    $casos++;

    $moradorInexistente = capturar(static fn () => $servico->criar([
        'bloco' => 'Bloco C',
        'numero_apartamento' => '301',
        'andar' => 3,
        'id_morador' => 999,
    ]));
    afirmar(
        'recusa morador inexistente no campo id_morador',
        $moradorInexistente instanceof ValidationException
            && ($moradorInexistente->fields()['id_morador'] ?? '') === UnidadeService::MENSAGEM_MORADOR_INEXISTENTE,
    );
    $casos++;

    $atualizada = $servico->atualizar((int) $u2->id(), [
        'bloco' => 'Bloco A',
        'numero_apartamento' => '102',
        'andar' => 2,
        'id_morador' => $bruno->id(),
    ]);
    afirmarIgual(['Bruno Costa', 2], [$atualizada->nomeMorador(), $atualizada->andar()], 'atualizar mantendo próprio bloco+apto funciona');
    $casos++;

    $ausente = capturar(static fn () => $servico->buscar(999));
    afirmar('buscar unidade ausente lança NotFoundException', $ausente instanceof NotFoundException);
    $casos++;

    $pagina = $servico->listarPaginado(1, 2);
    $json = UnidadePresenter::paginated($pagina);
    afirmarIgual(2, count($json['data']), 'paginação de unidades respeita por_pagina');
    $casos++;
    afirmarIgual(3, $json['meta']['total'], 'meta.total reflete o total de unidades');
    $casos++;

    // Integridade referencial real no SQLite + ErrorHandler + MysqlDialect
    $pdo = bancoEmMemoria();
    $repoMoradorSql = new PdoMoradorRepository($pdo, new SqliteDialect());
    $repoUnidadeSql = new PdoUnidadeRepository($pdo, new SqliteDialect());
    $mSql = $repoMoradorSql->criar(new Morador(null, 'Ana SQLite', new Cpf('11144477735'), 'MG-1', 'Mae'));
    $repoUnidadeSql->criar(new Unidade(null, 'Bloco A', '101', 1, (int) $mSql->id()));

    $fkErro = capturar(static fn (): bool => $repoMoradorSql->remover((int) $mSql->id()));
    afirmar(
        'excluir morador vinculado a unidade lança IntegrityConflictException',
        $fkErro instanceof IntegrityConflictException,
    );
    $casos++;

    $handler = new ErrorHandler();
    $respConflito = $handler->toResponse(new UnidadeConflictException());
    afirmarIgual([409, 'unidade_conflict'], [$respConflito->status, $respConflito->body['error']['code'] ?? ''], 'UnidadeConflictException responde 409 unidade_conflict');
    $casos++;

    $mysqlDialect = new MysqlDialect();
    afirmar(
        'MysqlDialect identifica conflito uk_unidades_bloco_apartamento via termos genéricos',
        $mysqlDialect->isUniqueViolation(new PDOException(
            "SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry 'Bloco A-101' for key 'unidades.uk_unidades_bloco_apartamento'",
            23000,
        ), ['bloco', 'apartamento']),
    );
    $casos++;

    return $casos;
}

function contratoUnidades(UnidadeRepository $unidades, MoradorRepository $moradores, string $onde): int
{
    $casos = 0;

    afirmarIgual([], $unidades->paginar(10, 0), "[$onde] unidades começa vazia");
    $casos++;
    afirmarIgual(0, $unidades->contar(), "[$onde] contar unidades começa em zero");
    $casos++;

    $ana = $moradores->criar(new Morador(null, 'Ana Clara', new Cpf('11144477735'), 'MG-1', 'Helena'));
    $bruno = $moradores->criar(new Morador(null, 'Bruno Costa', new Cpf('52998224725'), 'SP-2', 'Carla'));

    $u1 = $unidades->criar(new Unidade(null, 'Bloco B', '201', 2, (int) $bruno->id()));
    $u2 = $unidades->criar(new Unidade(null, 'Bloco A', '102', 1, (int) $ana->id()));
    $u3 = $unidades->criar(new Unidade(null, 'Bloco A', '101', 1, (int) $ana->id()));

    afirmar("[$onde] criar unidade gera id", $u1->id() !== null);
    $casos++;
    afirmarIgual('Bruno Costa', $u1->nomeMorador(), "[$onde] criar devolve nome_morador preenchido");
    $casos++;
    afirmarIgual(3, $unidades->contar(), "[$onde] contar devolve 3 unidades");
    $casos++;

    $lida = $unidades->buscar((int) $u2->id());
    afirmar(
        "[$onde] buscar unidade traz dados e nome_morador",
        $lida instanceof Unidade && $lida->nomeMorador() === 'Ana Clara' && $lida->numeroApartamento() === '102',
    );
    $casos++;

    $ordenadas = $unidades->paginar(2, 0);
    afirmarIgual(
        ['Bloco A/101', 'Bloco A/102'],
        array_map(static fn (Unidade $u): string => $u->bloco() . '/' . $u->numeroApartamento(), $ordenadas),
        "[$onde] paginar ordena por bloco e apartamento",
    );
    $casos++;

    afirmarIgual(
        (int) $u3->id(),
        $unidades->buscarPorBlocoEApartamento('bloco a', '101')?->id(),
        "[$onde] buscarPorBlocoEApartamento ignora maiúsculas/minúsculas",
    );
    $casos++;

    $dup = capturar(static fn (): Unidade => $unidades->criar(new Unidade(null, 'bloco a', '101', 1, (int) $bruno->id())));
    afirmar("[$onde] duplicar bloco+apartamento (case-insensitive) lança UnidadeConflictException", $dup instanceof UnidadeConflictException);
    $casos++;

    afirmarIgual(true, $unidades->atualizar(new Unidade((int) $u3->id(), 'Bloco A', '101', 0, (int) $bruno->id())), "[$onde] atualizar devolve true");
    $casos++;
    afirmarIgual('Bruno Costa', $unidades->buscar((int) $u3->id())?->nomeMorador(), "[$onde] atualizar troca o morador responsável");
    $casos++;

    afirmarIgual(true, $unidades->remover((int) $u3->id()), "[$onde] remover devolve true");
    $casos++;
    afirmarIgual(null, $unidades->buscar((int) $u3->id()), "[$onde] unidade removida some");
    $casos++;

    return $casos;
}
