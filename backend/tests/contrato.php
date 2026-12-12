<?php

declare(strict_types=1);

use App\Domain\Cpf;
use App\Domain\Morador;
use App\Exception\CpfConflictException;
use App\Repository\MoradorRepository;

/**
 * O contrato de MoradorRepository, escrito uma vez e rodado contra as duas
 * implementações: PdoMoradorRepository (SQLite) e MoradorRepositoryEmMemoria.
 *
 * $onde entra no prefixo de cada asserção porque um dublê que mente sozinho
 * não prova nada: quando um caso falha, a mensagem diz qual lado quebrou.
 * O contrato é o da interface e do domínio — nada aqui menciona PDO ou SQL.
 */
function contrato(MoradorRepository $repositorio, string $onde): int
{
    $casos = 0;

    afirmarIgual([], $repositorio->paginar(10, 0), "[$onde] a coleção começa vazia");
    $casos++;
    afirmarIgual(0, $repositorio->contar(), "[$onde] contar começa em zero");
    $casos++;

    $maria = $repositorio->criar(
        new Morador(null, 'Maria da Silva', new Cpf('111.444.777-35'), 'MG-1234', 'Ana Lima'),
    );

    afirmar("[$onde] criar devolve o morador com o id gravado", $maria->id() !== null);
    $casos++;
    afirmarIgual(
        ['Maria da Silva', '11144477735', 'MG-1234', 'Ana Lima'],
        [$maria->nome(), $maria->cpf()->digitos(), $maria->rg(), $maria->nomeGenitora()],
        "[$onde] criar devolve os quatro campos inteiros",
    );
    $casos++;

    $lido = $repositorio->buscar((int) $maria->id());
    afirmar(
        "[$onde] buscar devolve o morador gravado",
        $lido instanceof Morador && $lido->nome() === 'Maria da Silva',
    );
    $casos++;
    afirmarIgual(null, $repositorio->buscar(99), "[$onde] buscar de id ausente devolve null");
    $casos++;
    afirmarIgual(
        (int) $maria->id(),
        $repositorio->buscarPorCpf('11144477735')?->id(),
        "[$onde] buscarPorCpf acha pelo CPF só com dígitos",
    );
    $casos++;
    afirmarIgual(null, $repositorio->buscarPorCpf('52998224725'), "[$onde] buscarPorCpf de CPF ausente devolve null");
    $casos++;

    $repositorio->criar(new Morador(null, 'Zeca Prado', new Cpf('52998224725'), 'SP-1', 'Rita Prado'));
    $repositorio->criar(new Morador(null, 'ana Clara', new Cpf('12345678909'), 'RJ-2', 'Bia Clara'));

    $todos = $repositorio->paginar(10, 0);
    afirmarIgual(
        ['ana Clara', 'Maria da Silva', 'Zeca Prado'],
        array_map(static fn (Morador $morador): string => $morador->nome(), $todos),
        "[$onde] paginar ordena por nome sem diferenciar maiúsculas",
    );
    $casos++;
    afirmar("[$onde] paginar devolve Morador, não array", $todos[0] instanceof Morador);
    $casos++;

    afirmarIgual(3, $repositorio->contar(), "[$onde] contar devolve o total de registros");
    $casos++;
    afirmarIgual(
        ['ana Clara', 'Maria da Silva'],
        array_map(static fn (Morador $morador): string => $morador->nome(), $repositorio->paginar(2, 0)),
        "[$onde] paginar devolve a primeira fatia respeitando a ordenação",
    );
    $casos++;
    afirmarIgual(
        ['Zeca Prado'],
        array_map(static fn (Morador $morador): string => $morador->nome(), $repositorio->paginar(2, 2)),
        "[$onde] paginar devolve a segunda fatia com deslocamento",
    );
    $casos++;
    afirmarIgual([], $repositorio->paginar(2, 10), "[$onde] paginar além do fim devolve lista vazia");
    $casos++;

    $alterado = new Morador((int) $maria->id(), 'Maria Santos', new Cpf('11144477735'), 'MG-1', 'Ana Lima');
    afirmarIgual(true, $repositorio->atualizar($alterado), "[$onde] atualizar de id existente devolve true");
    $casos++;
    afirmarIgual(
        'Maria Santos',
        $repositorio->buscar((int) $maria->id())?->nome(),
        "[$onde] e a alteração fica gravada",
    );
    $casos++;

    afirmarIgual(false, $repositorio->atualizar(
        new Morador(99, 'Fantasma', new Cpf('39053344705'), 'X-1', 'Y'),
    ), "[$onde] atualizar de id ausente devolve false");
    $casos++;
    afirmarIgual(3, $repositorio->contar(), "[$onde] e atualizar de id ausente não cria ninguém");
    $casos++;

    afirmarIgual(true, $repositorio->remover((int) $maria->id()), "[$onde] remover de id existente devolve true");
    $casos++;
    afirmarIgual(null, $repositorio->buscar((int) $maria->id()), "[$onde] e o morador some");
    $casos++;
    afirmarIgual(false, $repositorio->remover((int) $maria->id()), "[$onde] remover repetido devolve false");
    $casos++;

    $erro = capturar(static fn (): Morador => $repositorio->criar(
        new Morador(null, 'Outra Maria', new Cpf('52998224725'), 'MG-9', 'Ana Lima'),
    ));
    afirmar(
        "[$onde] criar com CPF repetido lança CpfConflictException",
        $erro instanceof CpfConflictException,
        'recebi ' . $erro::class,
    );
    $casos++;

    return $casos;
}
