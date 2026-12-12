import { ApiError, criarMoradoresApi } from '../../public/js/api.js';
import { afirmar, afirmarContem, afirmarIgual, capturar } from '../assertivas.js';

const BASE = 'http://api.teste';

/** Resposta mínima no formato do fetch; `json` ausente simula corpo não-JSON. */
function resposta(payload, status = 200) {
  return {
    ok: status >= 200 && status < 300,
    status,
    json: async () => {
      if (payload === undefined) {
        throw new SyntaxError('Unexpected token < in JSON at position 0');
      }

      return payload;
    },
  };
}

function apiCom(fetchImpl) {
  return criarMoradoresApi({ baseUrl: BASE, fetchImpl });
}

/**
 * O cliente HTTP: contrato de sucesso, de erro da API e de resposta quebrada.
 * fetch entra por parâmetro, então nada aqui abre socket.
 */
export async function testeApi() {
  let casos = 0;

  let urlLista;

  const lista = apiCom(async (url) => {
    urlLista = url;

    return resposta({
      data: [{ id: 1, nome: 'Maria' }],
      meta: {
        total: 12,
        pagina: 2,
        por_pagina: 5,
        total_paginas: 3,
        tem_anterior: true,
        tem_proxima: true,
      },
    });
  });

  const paginado = await lista.listar({ pagina: 2, porPagina: 5 });
  afirmarIgual(`${BASE}/moradores?pagina=2&por_pagina=5`, urlLista, 'listar envia pagina e por_pagina na query string');
  casos += 1;
  afirmarIgual([{ id: 1, nome: 'Maria' }], paginado.data, 'listar devolve os itens da página em data');
  casos += 1;
  afirmarIgual(12, paginado.meta.total, 'listar preserva meta.total');
  casos += 1;
  afirmarIgual(3, paginado.meta.total_paginas, 'listar preserva meta.total_paginas');
  casos += 1;

  const listaSemMeta = apiCom(async () => resposta({ data: [{ id: 1, nome: 'Maria' }] }));
  const semMeta = await capturar(() => listaSemMeta.listar());
  afirmar('listar rejeita payload sem meta com ApiError', semMeta instanceof ApiError);
  casos += 1;

  const detalhe = apiCom(async () => resposta({ data: { id: 7, nome: 'Ana' } }));
  afirmarIgual({ id: 7, nome: 'Ana' }, await detalhe.buscar(7), 'buscar devolve o objeto de data');
  casos += 1;

  let pedido;

  const criacao = apiCom(async (url, opcoes) => {
    pedido = { url, opcoes };

    return resposta({ data: { id: 7 } }, 201);
  });

  afirmarIgual({ id: 7 }, await criacao.criar({ nome: 'Maria' }), 'criar devolve o morador gravado');
  casos += 1;
  afirmarIgual(`${BASE}/moradores`, pedido.url, 'criar chama POST /moradores');
  casos += 1;
  afirmarIgual('POST', pedido.opcoes.method, 'com o verbo POST');
  casos += 1;
  afirmarIgual('application/json', pedido.opcoes.headers['Content-Type'], 'e Content-Type JSON');
  casos += 1;
  afirmarIgual({ nome: 'Maria' }, JSON.parse(pedido.opcoes.body), 'enviando os dados serializados');
  casos += 1;

  const remocao = apiCom(async () => resposta(undefined, 204));
  afirmarIgual(null, await remocao.remover(7), '204 devolve null em vez de tentar ler JSON');
  casos += 1;

  const validacao = apiCom(async () => resposta({
    error: {
      code: 'validation_error',
      message: 'Existem campos inválidos na requisição.',
      fields: { cpf: 'Já existe um morador cadastrado com este CPF.' },
    },
  }, 422));

  const invalido = await capturar(() => validacao.criar({}));

  afirmar('erro da API vira ApiError', invalido instanceof ApiError, `recebi ${invalido?.constructor?.name}`);
  casos += 1;
  afirmarIgual(422, invalido.status, 'com o status HTTP');
  casos += 1;
  afirmarIgual(
    { cpf: 'Já existe um morador cadastrado com este CPF.' },
    invalido.fields,
    'e os erros por campo, prontos para o formulário',
  );
  casos += 1;

  const html = apiCom(async () => resposta(undefined, 200));
  const quebrada = await capturar(() => html.listar());

  afirmar('2xx sem JSON vira ApiError', quebrada instanceof ApiError, `recebi ${quebrada?.constructor?.name}`);
  casos += 1;
  afirmarIgual(200, quebrada.status, 'com o status recebido');
  casos += 1;
  afirmarContem('não é JSON', quebrada.message, 'e uma mensagem que explica o problema');
  casos += 1;

  const semCorpo = apiCom(async () => resposta(undefined, 500));
  const generico = await capturar(() => semCorpo.listar());

  afirmarIgual(500, generico.status, 'erro sem corpo JSON preserva o status');
  casos += 1;
  afirmarIgual('Erro inesperado (HTTP 500).', generico.message, 'e usa a mensagem genérica');
  casos += 1;

  const semRede = apiCom(async () => {
    throw new TypeError('fetch failed');
  });
  const offline = await capturar(() => semRede.listar());

  afirmarIgual(0, offline.status, 'falha de rede vira ApiError com status 0');
  casos += 1;
  afirmarContem('Não foi possível conectar', offline.message, 'com uma mensagem acionável');
  casos += 1;

  return casos;
}
