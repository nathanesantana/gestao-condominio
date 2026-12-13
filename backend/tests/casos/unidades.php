<?php

declare(strict_types=1);

/**
 * Casos HTTP de unidades habitacionais (1:N com moradores).
 */
function testeUnidadesCrud(): int
{
    $casos = 0;
    $idMorador = cadastrar(morador(['nome' => 'Morador Unidade Teste']));
    $bloco = 'Bloco T' . random_int(10, 99);
    $idUnidade1 = 0;
    $idUnidade2 = 0;

    try {
        $criada1 = api('POST', '/unidades', [
            'bloco' => $bloco,
            'numero_apartamento' => '101',
            'andar' => 1,
            'id_morador' => $idMorador,
        ]);
        $dados1 = corpo($criada1)['data'] ?? [];
        $idUnidade1 = (int) ($dados1['id'] ?? 0);

        afirmarIgual(201, $criada1['status'], 'criar unidade responde 201');
        $casos++;
        afirmarIgual('/unidades/' . $idUnidade1, $criada1['cabecalhos']['location'] ?? '', 'com Location /unidades/{id}');
        $casos++;
        afirmarIgual('Morador Unidade Teste', $dados1['nome_morador'] ?? '', 'devolve nome_morador do responsável');
        $casos++;

        // Mesmo morador responsável por uma segunda unidade (relacionamento 1:N)
        $criada2 = api('POST', '/unidades', [
            'bloco' => $bloco,
            'numero_apartamento' => '102',
            'andar' => 1,
            'id_morador' => $idMorador,
        ]);
        $idUnidade2 = (int) (corpo($criada2)['data']['id'] ?? 0);
        afirmarIgual(201, $criada2['status'], 'mesmo morador pode ter mais de uma unidade (1:N)');
        $casos++;

        // Bloco + apartamento duplicado deve ser recusado com 422
        $duplicada = api('POST', '/unidades', [
            'bloco' => $bloco,
            'numero_apartamento' => '101',
            'andar' => 1,
            'id_morador' => $idMorador,
        ]);
        afirmarIgual(422, $duplicada['status'], 'bloco + apartamento duplicado responde 422');
        $casos++;

        // Morador inexistente deve ser recusado com 422
        $semMorador = api('POST', '/unidades', [
            'bloco' => $bloco,
            'numero_apartamento' => '103',
            'andar' => 1,
            'id_morador' => 999999,
        ]);
        afirmarIgual(422, $semMorador['status'], 'morador inexistente responde 422');
        $casos++;

        // Andar negativo deve ser recusado com 422
        $andarNegativo = api('POST', '/unidades', [
            'bloco' => $bloco,
            'numero_apartamento' => '104',
            'andar' => -2,
            'id_morador' => $idMorador,
        ]);
        afirmarIgual(422, $andarNegativo['status'], 'andar negativo responde 422');
        $casos++;

        // Listagem paginada
        $lista = api('GET', '/unidades?pagina=1&por_pagina=5');
        afirmarIgual(200, $lista['status'], 'GET /unidades responde 200');
        $casos++;
        afirmar('meta.total >= 2 em GET /unidades', (corpo($lista)['meta']['total'] ?? 0) >= 2);
        $casos++;

        // Atualização
        $atualizada = api('PUT', '/unidades/' . $idUnidade1, [
            'bloco' => $bloco,
            'numero_apartamento' => '101',
            'andar' => 0,
            'id_morador' => $idMorador,
        ]);
        afirmarIgual(200, $atualizada['status'], 'PUT /unidades/{id} responde 200');
        $casos++;
        afirmarIgual(0, corpo($atualizada)['data']['andar'] ?? -1, 'atualização grava andar 0 (térreo)');
        $casos++;

        // Excluir morador vinculado a unidade deve ser impedido pela FK (409)
        $excluirVinculado = api('DELETE', '/moradores/' . $idMorador);
        afirmarIgual(409, $excluirVinculado['status'], 'excluir morador vinculado a unidade responde 409');
        $casos++;

        // Remoção das unidades
        $rem1 = api('DELETE', '/unidades/' . $idUnidade1);
        afirmarIgual(204, $rem1['status'], 'DELETE /unidades/{id} responde 204');
        $casos++;
        $idUnidade1 = 0;

        $rem2 = api('DELETE', '/unidades/' . $idUnidade2);
        afirmarIgual(204, $rem2['status'], 'segunda unidade removida com 204');
        $casos++;
        $idUnidade2 = 0;
    } finally {
        if ($idUnidade1 > 0) {
            api('DELETE', '/unidades/' . $idUnidade1);
        }
        if ($idUnidade2 > 0) {
            api('DELETE', '/unidades/' . $idUnidade2);
        }
        apagar($idMorador);
    }

    return $casos;
}
