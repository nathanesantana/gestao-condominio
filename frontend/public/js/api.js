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

function criarClienteHttp({
  baseUrl = API_BASE_URL,
  fetchImpl = (entrada, opcoes) => globalThis.fetch(entrada, opcoes),
} = {}) {
  return async function request(path, { method = 'GET', body } = {}) {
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

    if (payload === null) {
      throw new ApiError(
        `Resposta inesperada do servidor (HTTP ${response.status}): o corpo não é JSON.`,
        response.status,
      );
    }

    return payload;
  };
}

function criarCrudPaginado(recurso, opcoes = {}) {
  const request = criarClienteHttp(opcoes);

  async function listar({ pagina = 1, porPagina = 10 } = {}) {
    const parametros = new URLSearchParams({
      pagina: String(pagina),
      por_pagina: String(porPagina),
    });
    const payload = await request(`${recurso}?${parametros.toString()}`);

    if (!Array.isArray(payload.data) || !payload.meta || typeof payload.meta !== 'object') {
      throw new ApiError('Resposta inesperada do servidor: formato de paginação inválido.', 200);
    }

    return {
      data: payload.data,
      meta: payload.meta,
    };
  }

  return {
    listar,

    buscar: async (id) => (await request(`${recurso}/${id}`)).data,

    criar: async (dados) => (await request(recurso, { method: 'POST', body: dados })).data,

    atualizar: async (id, dados) => (await request(`${recurso}/${id}`, { method: 'PUT', body: dados })).data,

    remover: async (id) => request(`${recurso}/${id}`, { method: 'DELETE' }),
  };
}

/**
 * Cria o cliente HTTP da API de moradores.
 * `baseUrl` e `fetchImpl` entram por parâmetro para permitir testes sem rede (DIP).
 */
export function criarMoradoresApi(opcoes = {}) {
  return criarCrudPaginado('/moradores', opcoes);
}

/**
 * Cria o cliente HTTP da API de unidades habitacionais.
 */
export function criarUnidadesApi(opcoes = {}) {
  return criarCrudPaginado('/unidades', opcoes);
}

/** Instâncias padrão usadas pela aplicação. */
export const moradoresApi = criarMoradoresApi();
export const unidadesApi = criarUnidadesApi();
