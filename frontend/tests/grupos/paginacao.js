import {
  calcularPaginasVisiveis,
  configurarPaginacao,
  ocultarPaginacao,
  renderizarPaginacao,
} from '../../public/js/ui/paginacao.js';
import { afirmar, afirmarIgual } from '../assertivas.js';

function criarElemento(tag) {
  return {
    tagName: tag.toUpperCase(),
    className: '',
    textContent: '',
    hidden: false,
    disabled: false,
    value: '',
    type: '',
    children: [],
    attributes: {},
    listeners: {},
    append(...filhos) {
      this.children.push(...filhos);
    },
    replaceChildren(...filhos) {
      this.children = [...filhos];
    },
    setAttribute(nome, valor) {
      this.attributes[nome] = String(valor);
    },
    addEventListener(evento, handler) {
      this.listeners[evento] = handler;
    },
    disparar(evento, payload = { target: this }) {
      this.listeners[evento]?.(payload);
    },
  };
}

function comDomPaginacao(acao) {
  const barra = criarElemento('nav');
  const resumo = criarElemento('p');
  const porPagina = criarElemento('select');
  const botaoAnterior = criarElemento('button');
  const botaoProxima = criarElemento('button');
  const listaPaginas = criarElemento('div');

  const porSeletor = {
    '#paginacao': barra,
    '#resumo-paginacao': resumo,
    '#por-pagina': porPagina,
    '#botao-pagina-anterior': botaoAnterior,
    '#botao-pagina-proxima': botaoProxima,
    '#lista-paginas': listaPaginas,
  };

  const documentAnterior = globalThis.document;
  globalThis.document = {
    querySelector: (seletor) => porSeletor[seletor] ?? null,
    createElement: criarElemento,
  };

  try {
    return acao({ barra, resumo, porPagina, botaoAnterior, botaoProxima, listaPaginas });
  } finally {
    if (documentAnterior === undefined) {
      delete globalThis.document;
    } else {
      globalThis.document = documentAnterior;
    }
  }
}

/**
 * Paginação da listagem: cálculo de páginas com reticências, estado dos botões
 * Anterior/Próxima, seletor de itens por página e ocultação quando vazio.
 */
export function testePaginacao() {
  let casos = 0;

  afirmarIgual([1], calcularPaginasVisiveis(1, 1), 'uma única página mostra [1]');
  casos += 1;
  afirmarIgual([1, 2, 3, 4, 5], calcularPaginasVisiveis(3, 5), 'até 7 páginas mostra todas sem reticências');
  casos += 1;
  afirmarIgual([1, 2, '...', 10], calcularPaginasVisiveis(1, 10), 'início de lista longa usa reticências à direita');
  casos += 1;
  afirmarIgual([1, '...', 4, 5, 6, '...', 10], calcularPaginasVisiveis(5, 10), 'meio de lista longa usa reticências dos dois lados');
  casos += 1;
  afirmarIgual([1, '...', 9, 10], calcularPaginasVisiveis(10, 10), 'fim de lista longa usa reticências à esquerda');
  casos += 1;

  comDomPaginacao(({ barra, resumo, porPagina, botaoAnterior, botaoProxima, listaPaginas }) => {
    let paginaEscolhida = null;
    let limiteEscolhido = null;

    configurarPaginacao({
      aoMudarPagina: (pagina) => { paginaEscolhida = pagina; },
      aoMudarPorPagina: (limite) => { limiteEscolhido = limite; },
    });

    renderizarPaginacao({
      total: 0,
      pagina: 1,
      por_pagina: 10,
      total_paginas: 1,
      tem_anterior: false,
      tem_proxima: false,
    }, 0);

    afirmar('oculta barra quando total é zero', barra.hidden === true);
    casos += 1;

    renderizarPaginacao({
      total: 25,
      pagina: 2,
      por_pagina: 10,
      total_paginas: 3,
      tem_anterior: true,
      tem_proxima: true,
    }, 10);

    afirmar('exibe barra quando há registros', barra.hidden === false);
    casos += 1;
    afirmarIgual('Mostrando 11–20 de 25', resumo.textContent, 'exibe faixa de registros da página atual');
    casos += 1;
    afirmarIgual('10', porPagina.value, 'sincroniza valor do seletor por página');
    casos += 1;
    afirmar('habilita Anterior e Próxima na página do meio', !botaoAnterior.disabled && !botaoProxima.disabled);
    casos += 1;
    afirmarIgual(3, listaPaginas.children.length, 'renderiza 3 botões de página');
    casos += 1;
    afirmarIgual('page', listaPaginas.children[1].attributes['aria-current'], 'marca aria-current na página ativa');
    casos += 1;

    listaPaginas.children[2].disparar('click');
    afirmarIgual(3, paginaEscolhida, 'clique no número de página dispara aoMudarPagina');
    casos += 1;

    botaoAnterior.disparar('click');
    afirmarIgual(1, paginaEscolhida, 'clique em Anterior vai para página anterior');
    casos += 1;

    botaoProxima.disparar('click');
    afirmarIgual(3, paginaEscolhida, 'clique em Próxima vai para próxima página');
    casos += 1;

    porPagina.value = '20';
    porPagina.disparar('change', { target: porPagina });
    afirmarIgual(20, limiteEscolhido, 'alterar seletor dispara aoMudarPorPagina');
    casos += 1;

    ocultarPaginacao();
    afirmar('ocultarPaginacao esconde a barra', barra.hidden === true);
    casos += 1;
  });

  return casos;
}
