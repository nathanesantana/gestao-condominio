/**
 * Controles de paginação reutilizáveis para listagens (moradores e unidades).
 * Consulta o DOM sob demanda (sem efeito colateral no import).
 */

function elemento(seletor) {
  return document.querySelector(seletor);
}

/**
 * Calcula os números de página exibidos na barra, inserindo '...' quando há
 * muitas páginas para manter o componente compacto em qualquer tela.
 */
export function calcularPaginasVisiveis(paginaAtual, totalPaginas) {
  if (totalPaginas <= 1) {
    return [1];
  }

  if (totalPaginas <= 7) {
    return Array.from({ length: totalPaginas }, (_, indice) => indice + 1);
  }

  const paginas = [1];
  const inicio = Math.max(2, paginaAtual - 1);
  const fim = Math.min(totalPaginas - 1, paginaAtual + 1);

  if (inicio > 2) {
    paginas.push('...');
  }

  for (let numero = inicio; numero <= fim; numero += 1) {
    paginas.push(numero);
  }

  if (fim < totalPaginas - 1) {
    paginas.push('...');
  }

  paginas.push(totalPaginas);

  return paginas;
}

export function criarControladorPaginacao(seletores) {
  let estadoAtual = null;
  let manipuladores = {
    aoMudarPagina: () => {},
    aoMudarPorPagina: () => {},
  };
  const elementosVinculados = new WeakSet();

  function vincularUmaVez(no, evento, handler) {
    if (!no || elementosVinculados.has(no)) {
      return;
    }

    no.addEventListener(evento, handler);
    elementosVinculados.add(no);
  }

  function configurar({ aoMudarPagina, aoMudarPorPagina } = {}) {
    manipuladores = {
      aoMudarPagina: aoMudarPagina ?? (() => {}),
      aoMudarPorPagina: aoMudarPorPagina ?? (() => {}),
    };

    vincularUmaVez(elemento(seletores.botaoAnterior), 'click', () => {
      if (estadoAtual?.tem_anterior) {
        manipuladores.aoMudarPagina(estadoAtual.pagina - 1);
      }
    });

    vincularUmaVez(elemento(seletores.botaoProxima), 'click', () => {
      if (estadoAtual?.tem_proxima) {
        manipuladores.aoMudarPagina(estadoAtual.pagina + 1);
      }
    });

    vincularUmaVez(elemento(seletores.seletorLimite), 'change', (evento) => {
      const novoLimite = Number(evento.target.value);

      if (Number.isInteger(novoLimite) && novoLimite > 0) {
        manipuladores.aoMudarPorPagina(novoLimite);
      }
    });
  }

  function ocultar() {
    estadoAtual = null;
    const barra = elemento(seletores.barra);

    if (barra) {
      barra.hidden = true;
    }
  }

  function renderizar(meta, quantidadeNaPagina) {
    const barra = elemento(seletores.barra);

    if (!barra) {
      return;
    }

    if (!meta || meta.total <= 0) {
      ocultar();
      return;
    }

    estadoAtual = meta;
    barra.hidden = false;

    const inicio = (meta.pagina - 1) * meta.por_pagina + 1;
    const fim = Math.min(meta.total, inicio + Math.max(quantidadeNaPagina, 0) - 1);
    const resumo = elemento(seletores.resumo);

    if (resumo) {
      resumo.textContent = `Mostrando ${inicio}–${fim} de ${meta.total}`;
    }

    const seletorLimite = elemento(seletores.seletorLimite);
    if (seletorLimite) {
      seletorLimite.value = String(meta.por_pagina);
    }

    const botaoAnterior = elemento(seletores.botaoAnterior);
    if (botaoAnterior) {
      botaoAnterior.disabled = !meta.tem_anterior;
    }

    const botaoProxima = elemento(seletores.botaoProxima);
    if (botaoProxima) {
      botaoProxima.disabled = !meta.tem_proxima;
    }

    const listaPaginas = elemento(seletores.listaPaginas);
    if (!listaPaginas) {
      return;
    }

    listaPaginas.replaceChildren();

    calcularPaginasVisiveis(meta.pagina, meta.total_paginas).forEach((item) => {
      if (item === '...') {
        const reticencias = document.createElement('span');
        reticencias.className = 'paginacao-reticencias';
        reticencias.setAttribute('aria-hidden', 'true');
        reticencias.textContent = '…';
        listaPaginas.append(reticencias);
        return;
      }

      const botao = document.createElement('button');
      botao.type = 'button';
      botao.className = item === meta.pagina
        ? 'paginacao-botao paginacao-botao--ativa'
        : 'paginacao-botao';
      botao.textContent = String(item);
      botao.setAttribute('aria-label', `Página ${item}`);

      if (item === meta.pagina) {
        botao.setAttribute('aria-current', 'page');
      } else {
        botao.addEventListener('click', () => manipuladores.aoMudarPagina(item));
      }

      listaPaginas.append(botao);
    });
  }

  return { configurar, ocultar, renderizar };
}

const paginacaoMoradores = criarControladorPaginacao({
  barra: '#paginacao',
  resumo: '#resumo-paginacao',
  seletorLimite: '#por-pagina',
  botaoAnterior: '#botao-pagina-anterior',
  botaoProxima: '#botao-pagina-proxima',
  listaPaginas: '#lista-paginas',
});

export function configurarPaginacao(opcoes) {
  paginacaoMoradores.configurar(opcoes);
}

export function ocultarPaginacao() {
  paginacaoMoradores.ocultar();
}

export function renderizarPaginacao(meta, quantidadeNaPagina) {
  paginacaoMoradores.renderizar(meta, quantidadeNaPagina);
}
