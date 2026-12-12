/**
 * Leitura e sincronização do estado de paginação com a URL do navegador.
 * Separado de app.js (SRP) e com location/history injetáveis (DIP).
 */

export const OPCOES_POR_PAGINA = [5, 10, 20, 50];
export const PADRAO_POR_PAGINA = 10;

export function lerEstadoPaginacao(
  search,
  opcoes = OPCOES_POR_PAGINA,
  padrao = PADRAO_POR_PAGINA,
) {
  const params = new URLSearchParams(search);
  const paginaUrl = Number(params.get('pagina'));
  const porPaginaUrl = Number(params.get('por_pagina'));

  return {
    pagina: Number.isInteger(paginaUrl) && paginaUrl > 0 ? paginaUrl : 1,
    porPagina: opcoes.includes(porPaginaUrl) ? porPaginaUrl : padrao,
  };
}

export function montarUrlPaginacao(
  pathname,
  { pagina, porPagina },
  padrao = PADRAO_POR_PAGINA,
) {
  const params = new URLSearchParams();

  if (pagina > 1) {
    params.set('pagina', String(pagina));
  }

  if (porPagina !== padrao) {
    params.set('por_pagina', String(porPagina));
  }

  const query = params.toString();

  return `${pathname}${query ? `?${query}` : ''}`;
}

export function criarSincronizadorUrl({
  locationImpl = globalThis.window?.location,
  historyImpl = globalThis.window?.history,
  opcoes = OPCOES_POR_PAGINA,
  padrao = PADRAO_POR_PAGINA,
} = {}) {
  return {
    ler: () => lerEstadoPaginacao(locationImpl?.search ?? '', opcoes, padrao),

    escrever: (estado) => {
      if (!locationImpl || !historyImpl) {
        return;
      }

      const destino = montarUrlPaginacao(locationImpl.pathname, estado, padrao);
      const atual = `${locationImpl.pathname}${locationImpl.search}`;

      if (atual !== destino) {
        historyImpl.replaceState(null, '', destino);
      }
    },
  };
}
