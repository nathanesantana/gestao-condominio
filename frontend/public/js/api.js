import { API_BASE_URL } from './config.js';

/**
 * Erro de API com status HTTP e erros por campo (quando houver).
 */
export class ApiError extends Error {
  constructor(message, status, fields = {}) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.fields = fields;
  }
}

async function lerJson(response) {
  try {
    return await response.json();
  } catch {
    return null;
  }
}

/**
 * Cria o cliente HTTP da API.
 *
 * `baseUrl` e `fetchImpl` entram por parâmetro para permitir testes
 * sem rede e sem depender de globais (inversão de dependência).
 */
export function criarPessoasApi({
  baseUrl = API_BASE_URL,
  fetchImpl = (entrada, opcoes) => globalThis.fetch(entrada, opcoes),
} = {}) {
  async function request(path, { method = 'GET', body } = {}) {
    const options = {
      method,
      headers: { Accept: 'application/json' },
    };

    if (body !== undefined) {
      options.headers['Content-Type'] = 'application/json';
      options.body = JSON.stringify(body);
    }

    let response;

    try {
      response = await fetchImpl(`${baseUrl}${path}`, options);
    } catch {
      throw new ApiError(
        'Não foi possível conectar ao servidor. Verifique se o backend está em execução.',
        0,
      );
    }

    if (response.status === 204) {
      return null;
    }

    const payload = await lerJson(response);

    if (!response.ok) {
      const erro = payload?.error;

      throw new ApiError(
        erro?.message ?? `Erro inesperado (HTTP ${response.status}).`,
        response.status,
        erro?.fields ?? {},
      );
    }

    // 2xx sem JSON: um proxy devolvendo HTML, um redirecionamento para a página
    // de login etc. Sem esta checagem, o chamador receberia null e quebraria
    // em "Cannot read properties of null (reading 'data')".
    if (payload === null) {
      throw new ApiError(
        `Resposta inesperada do servidor (HTTP ${response.status}): o corpo não é JSON.`,
        response.status,
      );
    }

    return payload;
  }

  return {
    listar: async ({ pagina = 1, porPagina = 10 } = {}) => {
      const parametros = new URLSearchParams({
        pagina: String(pagina),
        por_pagina: String(porPagina),
      });
      const payload = await request(`/pessoas?${parametros.toString()}`);
      const itens = Array.isArray(payload.data) ? payload.data : [];
      const total = payload.meta?.total ?? itens.length;
      const paginaAtual = payload.meta?.pagina ?? pagina;
      const limite = payload.meta?.por_pagina ?? porPagina;
      const totalPaginas = payload.meta?.total_paginas ?? Math.max(1, Math.ceil(total / limite));

      return {
        data: itens,
        meta: {
          total,
          pagina: paginaAtual,
          por_pagina: limite,
          total_paginas: totalPaginas,
          tem_anterior: payload.meta?.tem_anterior ?? paginaAtual > 1,
          tem_proxima: payload.meta?.tem_proxima ?? paginaAtual < totalPaginas,
        },
      };
    },

    buscar: async (id) => (await request(`/pessoas/${id}`)).data,

    criar: async (dados) => (await request('/pessoas', { method: 'POST', body: dados })).data,

    atualizar: async (id, dados) => (await request(`/pessoas/${id}`, { method: 'PUT', body: dados })).data,

    remover: async (id) => request(`/pessoas/${id}`, { method: 'DELETE' }),
  };
}

/** Instância usada pela aplicação, com a configuração padrão. */
export const pessoasApi = criarPessoasApi();

