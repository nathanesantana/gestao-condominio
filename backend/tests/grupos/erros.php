<?php

declare(strict_types=1);

use App\Database\DatabaseDriver;
use App\Database\DatabaseDriverFactory;
use App\Database\MysqlDialect;
use App\Database\MysqlDriver;
use App\Database\SqlDialect;
use App\Database\SqliteDialect;
use App\Database\SqliteDriver;
use App\Domain\Cpf;
use App\Domain\Morador;
use App\Exception\CpfConflictException;
use App\Exception\DomainConflictException;
use App\Exception\HttpException;
use App\Exception\IntegrityConflictException;
use App\Exception\MethodNotAllowedException;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Http\ErrorHandler;
use App\Repository\PdoMoradorRepository;

/**
 * O tradutor de exceções, dialetos SQL e registro de drivers.
 * Estes casos fixam o contrato JSON de erro que o frontend consome.
 */
function testeErros(): int
{
    $casos = 0;
    $handler = new ErrorHandler();

    $validacao = $handler->toResponse(new ValidationException(['cpf' => 'O CPF é obrigatório.']));
    afirmarIgual(422, $validacao->status, 'validação responde 422');
    $casos++;
    afirmarIgual('validation_error', $validacao->body['error']['code'] ?? '', 'com code validation_error');
    $casos++;
    afirmarIgual(
        ['cpf' => 'O CPF é obrigatório.'],
        $validacao->body['error']['fields'] ?? [],
        'e o mapa campo => mensagem',
    );
    $casos++;
    afirmarContem(
        'application/json',
        $validacao->headers['Content-Type'] ?? '',
        'sempre como JSON',
    );
    $casos++;

    $metodo = $handler->toResponse(new MethodNotAllowedException(['GET', 'POST']));
    afirmarIgual([405, 'method_not_allowed'], [$metodo->status, $metodo->body['error']['code'] ?? ''], 'método errado responde 405');
    $casos++;
    afirmarIgual('GET, POST', $metodo->headers['Allow'] ?? '', 'com a lista de verbos no cabeçalho Allow');
    $casos++;

    $ausente = $handler->toResponse(new NotFoundException('Morador não encontrado.'));
    afirmarIgual(
        [404, 'not_found', 'Morador não encontrado.'],
        [$ausente->status, $ausente->body['error']['code'] ?? '', $ausente->body['error']['message'] ?? ''],
        'recurso ausente responde 404 com a mensagem da exceção',
    );
    $casos++;

    $json = $handler->toResponse(
        new HttpException(400, 'invalid_json', 'O corpo da requisição não é um JSON válido.'),
    );
    afirmarIgual([400, 'invalid_json'], [$json->status, $json->body['error']['code'] ?? ''], 'JSON inválido responde 400');
    $casos++;

    $conflito = null;

    try {
        (new PdoMoradorRepository($pdo = bancoEmMemoria(), new SqliteDialect()))
            ->criar(new Morador(null, 'Maria da Silva', new Cpf('11144477735'), 'MG-1234', 'Ana Lima'));
        (new PdoMoradorRepository($pdo, new SqliteDialect()))
            ->criar(new Morador(null, 'Outro Morador', new Cpf('11144477735'), 'MG-1', 'Ana'));
        afirmar('o UNIQUE do schema deveria recusar o CPF repetido', false);
    } catch (CpfConflictException $recusado) {
        $conflito = $handler->toResponse($recusado);
    }

    afirmarIgual(
        [409, 'cpf_conflict'],
        [$conflito?->status, $conflito?->body['error']['code'] ?? ''],
        'CPF que o banco recusou vira CpfConflictException e responde 409',
    );
    $casos++;
    afirmarIgual(
        ['cpf' => 'Já existe um morador cadastrado com este CPF.'],
        $conflito?->body['error']['fields'] ?? [],
        'e aponta o campo cpf, como o 422 faria',
    );
    $casos++;
    afirmarIgual(
        'Já existe um morador cadastrado com este CPF.',
        $conflito?->body['error']['message'] ?? '',
        'com a mesma frase da pré-checagem',
    );
    $casos++;

    // Dialeto MySQL reconhece Duplicate entry de forma genérica (OCP / ISP).
    $mysqlDialect = new MysqlDialect();
    $erroMysql = new PDOException(
        "SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry '11144477735' for key 'moradores.uk_moradores_cpf'",
        23000,
    );
    afirmar(
        'MysqlDialect identifica violação de unicidade de CPF via termos',
        $mysqlDialect->isUniqueViolation($erroMysql, ['cpf']),
    );
    $casos++;
    afirmar(
        'MysqlDialect não classifica NOT NULL como violação de CPF',
        !$mysqlDialect->isUniqueViolation(new PDOException("Column 'nome' cannot be null", 23000), ['cpf']),
    );
    $casos++;

    // Qualquer nova subclasse de DomainConflictException funciona sem editar ErrorHandler (OCP).
    $conflitoCustom = $handler->toResponse(new class () extends DomainConflictException {
        public function __construct()
        {
            parent::__construct('placa_conflict', 'placa', 'Placa já cadastrada.');
        }
    });
    afirmarIgual(
        [409, 'placa_conflict', ['placa' => 'Placa já cadastrada.']],
        [
            $conflitoCustom->status,
            $conflitoCustom->body['error']['code'] ?? '',
            $conflitoCustom->body['error']['fields'] ?? [],
        ],
        'ErrorHandler traduz qualquer DomainConflictException para 409 sem modificação (OCP)',
    );
    $casos++;

    // Violação de integridade genérica (ex.: NOT NULL) vira IntegrityConflictException -> 409 genérico.
    $arquivoIntegridade = sys_get_temp_dir() . '/gestao-condominio-integridade.log';
    @unlink($arquivoIntegridade);
    $logAnteriorIntegridade = ini_set('error_log', $arquivoIntegridade);
    $outraIntegridade = $handler->toResponse(
        new IntegrityConflictException(
            previous: new PDOException('NOT NULL constraint failed: moradores.nome', 23000),
        ),
    );
    ini_set('error_log', $logAnteriorIntegridade === false ? '' : $logAnteriorIntegridade);

    afirmarIgual(
        [409, 'integrity_conflict'],
        [$outraIntegridade->status, $outraIntegridade->body['error']['code'] ?? ''],
        'IntegrityConflictException responde 409 genérico',
    );
    $casos++;
    afirmar(
        'e não aponta o campo cpf',
        !isset($outraIntegridade->body['error']['fields']['cpf']),
    );
    $casos++;
    @unlink($arquivoIntegridade);

    // Registro de drivers (OCP): resolve sqlite/mysql, aceita registro externo e falha para desconhecido.
    $factory = DatabaseDriverFactory::default();
    afirmar(
        'DatabaseDriverFactory resolve SqliteDriver',
        $factory->create('sqlite', ['path' => ':memory:']) instanceof SqliteDriver,
    );
    $casos++;
    afirmar(
        'DatabaseDriverFactory resolve MysqlDriver',
        $factory->create('mysql', ['host' => 'localhost', 'port' => 3306, 'database' => 'app', 'user' => 'u', 'password' => 'p']) instanceof MysqlDriver,
    );
    $casos++;
    $driverDesconhecido = capturar(static fn (): DatabaseDriver => $factory->create('oracle', []));
    afirmar(
        'driver desconhecido falha cedo com InvalidArgumentException',
        $driverDesconhecido instanceof InvalidArgumentException,
    );
    $casos++;

    $factory->register('custom', static fn (): DatabaseDriver => new class () implements DatabaseDriver {
        public function connect(): PDO { return bancoEmMemoria(); }
        public function dialect(): SqlDialect { return new SqliteDialect(); }
        public function schemaFile(): string { return 'schema.sql'; }
        public function prepareEnvironment(): void {}
        public function maxConnectionAttempts(): int { return 1; }
        public function description(): string { return 'custom'; }
    });
    afirmarIgual('custom', $factory->create('custom', [])->description(), 'aceita registrar novo driver sem alterar a fábrica');
    $casos++;

    $arquivoDeLog = sys_get_temp_dir() . '/gestao-condominio-erro.log';
    @unlink($arquivoDeLog);
    $logAnterior = ini_set('error_log', $arquivoDeLog);
    $interno = $handler->toResponse(new RuntimeException('senha=segredo vazou no log'));
    ini_set('error_log', $logAnterior === false ? '' : $logAnterior);

    afirmarIgual(
        [500, 'internal_error', 'Erro interno do servidor.'],
        [
            $interno->status,
            $interno->body['error']['code'] ?? '',
            $interno->body['error']['message'] ?? '',
        ],
        'erro não previsto responde 500 sem vazar a mensagem interna',
    );
    $casos++;
    afirmarContem(
        'RuntimeException',
        (string) @file_get_contents($arquivoDeLog),
        'e manda o detalhe para o log, não para o cliente',
    );
    $casos++;
    @unlink($arquivoDeLog);

    return $casos;
}
