<?php

declare(strict_types=1);

/**
 * Casos de CRUD pela API: cada teste cria o próprio morador com CPF inédito e
 * apaga no fim, para que a ordem não importe e o banco possa ter dados.
 */

function testeHealth(): int
{
    $resposta = api('GET', '/health');

    afirmarIgual(200, $resposta['status'], 'health responde 200');
    afirmarIgual(['status' => 'ok'], corpo($resposta), 'e informa que está de pé');

    return 2;
}

function testeLista(): int
{
    $resposta = api('GET', '/moradores');
    $dados = corpo($resposta);
    $meta = $dados['meta'] ?? [];

    afirmarIgual(200, $resposta['status'], 'a lista responde 200');
    afirmar('data é uma lista', is_array($dados['data'] ?? null));
    afirmar('meta.total é inteiro', is_int($meta['total'] ?? null));
    afirmarIgual(1, $meta['pagina'] ?? 0, 'página padrão é 1');
    afirmarIgual(10, $meta['por_pagina'] ?? 0, 'por_pagina padrão é 10');
    afirmar('meta.total_paginas é inteiro >= 1', is_int($meta['total_paginas'] ?? null) && $meta['total_paginas'] >= 1);

    return 6;
}

function testePaginacao(): int
{
    $ids = [
        cadastrar(morador(['nome' => 'AA Paginacao Um'])),
        cadastrar(morador(['nome' => 'AA Paginacao Dois'])),
        cadastrar(morador(['nome' => 'AA Paginacao Tres'])),
    ];

    try {
        $pagina1 = corpo(api('GET', '/moradores?pagina=1&por_pagina=2'));
        $pagina2 = corpo(api('GET', '/moradores?pagina=2&por_pagina=2'));
        $alem = corpo(api('GET', '/moradores?pagina=999&por_pagina=2'));

        afirmarIgual(2, count($pagina1['data'] ?? []), 'página 1 respeita por_pagina=2');
        afirmarIgual(1, $pagina1['meta']['pagina'] ?? 0, 'meta.pagina confirma página 1');
        afirmarIgual(false, $pagina1['meta']['tem_anterior'] ?? true, 'página 1 não tem anterior');
        afirmarIgual(true, $pagina1['meta']['tem_proxima'] ?? false, 'página 1 tem próxima');
        afirmarIgual(2, $pagina2['meta']['pagina'] ?? 0, 'meta.pagina confirma página 2');
        afirmarIgual(true, $pagina2['meta']['tem_anterior'] ?? false, 'página 2 tem anterior');
        afirmarIgual(
            $alem['meta']['total_paginas'] ?? -1,
            $alem['meta']['pagina'] ?? -2,
            'página além do total é ajustada para a última página',
        );
    } finally {
        foreach ($ids as $id) {
            apagar($id);
        }
    }

    return 7;
}

function testeCriar(): int
{
    $dados = morador();
    $resposta = api('POST', '/moradores', $dados);
    $criado = corpo($resposta)['data'] ?? [];

    afirmarIgual(201, $resposta['status'], 'criar responde 201');
    afirmarIgual(
        '/moradores/' . ($criado['id'] ?? ''),
        $resposta['cabecalhos']['location'] ?? '',
        'com Location do recurso',
    );
    afirmar('devolve o id inteiro', is_int($criado['id'] ?? null));
    afirmarIgual(
        preg_replace('/\D+/', '', (string) $dados['cpf']),
        $criado['cpf'] ?? '',
        'e o CPF só com dígitos',
    );
    afirmarIgual($dados['nome'], $criado['nome'] ?? '', 'com o nome gravado');

    apagar((int) ($criado['id'] ?? 0));

    return 5;
}

function testeCriarInvalido(): int
{
    $resposta = api('POST', '/moradores', ['nome' => '', 'cpf' => '123', 'rg' => '', 'nome_genitora' => '']);
    $erro = corpo($resposta)['error'] ?? [];

    afirmarIgual(422, $resposta['status'], 'dados inválidos respondem 422');
    afirmarIgual('validation_error', $erro['code'] ?? '', 'com code validation_error');
    afirmarIgual(
        ['nome', 'cpf', 'rg', 'nome_genitora'],
        array_keys($erro['fields'] ?? []),
        'e um erro por campo',
    );

    return 3;
}

function testeCpfRepetido(): int
{
    $dados = morador();
    $id = cadastrar($dados);

    $repetido = api('POST', '/moradores', morador(['cpf' => $dados['cpf']]));
    $campos = corpo($repetido)['error']['fields'] ?? [];

    afirmarIgual(422, $repetido['status'], 'CPF repetido responde 422');
    afirmarIgual(
        'Já existe um morador cadastrado com este CPF.',
        $campos['cpf'] ?? '',
        'com a mensagem no campo cpf',
    );

    $lista = corpo(api('GET', '/moradores?por_pagina=100'))['data'] ?? [];
    $cpf = preg_replace('/\D+/', '', (string) $dados['cpf']);
    $mesmoCpf = array_filter($lista, static fn (array $item): bool => ($item['cpf'] ?? '') === $cpf);
    afirmarIgual(1, count($mesmoCpf), 'e só existe um morador com esse CPF');

    apagar($id);

    return 3;
}

function testeBuscar(): int
{
    $dados = morador();
    $id = cadastrar($dados);

    $encontrado = api('GET', '/moradores/' . $id);
    $ausente = api('GET', '/moradores/999999');

    afirmarIgual(200, $encontrado['status'], 'buscar responde 200');
    afirmarIgual($dados['nome'], corpo($encontrado)['data']['nome'] ?? '', 'com o morador certo');
    afirmarIgual(404, $ausente['status'], 'id ausente responde 404');
    afirmarIgual('not_found', corpo($ausente)['error']['code'] ?? '', 'com code not_found');

    apagar($id);

    return 4;
}

function testeAtualizar(): int
{
    $dados = morador();
    $id = cadastrar($dados);

    $alterado = api('PUT', '/moradores/' . $id, morador(['nome' => 'Maria Santos', 'cpf' => $dados['cpf']]));
    $repetido = api('PUT', '/moradores/999999', morador());

    afirmarIgual(200, $alterado['status'], 'atualizar responde 200');
    afirmarIgual('Maria Santos', corpo($alterado)['data']['nome'] ?? '', 'devolve o estado novo');
    afirmarIgual(
        'Maria Santos',
        corpo(api('GET', '/moradores/' . $id))['data']['nome'] ?? '',
        'e a alteração fica gravada',
    );
    afirmarIgual(404, $repetido['status'], 'atualizar id ausente responde 404');

    apagar($id);

    return 4;
}

function testeRemover(): int
{
    $id = cadastrar(morador());

    $removido = api('DELETE', '/moradores/' . $id);
    $depois = api('GET', '/moradores/' . $id);

    afirmarIgual(204, $removido['status'], 'remover responde 204');
    afirmarIgual('', $removido['corpo'], 'sem corpo');
    afirmarIgual(404, $depois['status'], 'e o morador some');

    return 3;
}
