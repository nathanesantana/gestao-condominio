import {
  alternarMenu,
  configurarNavegacao,
  fecharMenu,
  obterSecaoAtiva,
  selecionarSecao,
} from '../../public/js/ui/navegacao.js';
import { afirmar, afirmarIgual } from '../assertivas.js';

/** Elemento mínimo para exercitar navegacao.js no Node, sem jsdom. */
function criarElemento(atributos = {}) {
  const classes = new Set();
  const attrs = { ...atributos };
  const listeners = {};

  return {
    hidden: false,
    focado: false,
    classList: {
      add: (nome) => classes.add(nome),
      remove: (nome) => classes.delete(nome),
      contains: (nome) => classes.has(nome),
      toggle: (nome, forcar) => {
        const proximo = typeof forcar === 'boolean' ? forcar : !classes.has(nome);
        if (proximo) {
          classes.add(nome);
        } else {
          classes.delete(nome);
        }
        return proximo;
      },
    },
    getAttribute: (nome) => attrs[nome] ?? null,
    setAttribute: (nome, valor) => {
      attrs[nome] = String(valor);
    },
    removeAttribute: (nome) => {
      delete attrs[nome];
    },
    addEventListener: (evento, handler) => {
      listeners[evento] = handler;
    },
    disparar: (evento, payload = {}) => listeners[evento]?.(payload),
    focus() {
      this.focado = true;
    },
  };
}

function comDomNavegacao(acao) {
  const botaoMenu = criarElemento({ 'aria-expanded': 'false', 'aria-label': 'Abrir menu' });
  const menu = criarElemento();
  const botaoSair = criarElemento();

  const itemPessoas = criarElemento({ 'data-secao': 'pessoas' });
  const itemSenha = criarElemento({ 'data-secao': 'trocar-senha' });
  const secaoPessoas = criarElemento({ 'data-secao-conteudo': 'pessoas' });
  const secaoSenha = criarElemento({ 'data-secao-conteudo': 'trocar-senha' });
  secaoSenha.hidden = true;

  const listenersDocumento = {};
  const porSeletor = {
    '#botao-menu': botaoMenu,
    '#menu-navegacao': menu,
    '#botao-sair': botaoSair,
  };
  const listasPorSeletor = {
    '[data-secao]': [itemPessoas, itemSenha],
    '[data-secao-conteudo]': [secaoPessoas, secaoSenha],
  };

  const documentAnterior = globalThis.document;
  globalThis.document = {
    querySelector: (seletor) => porSeletor[seletor] ?? null,
    querySelectorAll: (seletor) => listasPorSeletor[seletor] ?? [],
    addEventListener: (evento, handler) => {
      listenersDocumento[evento] = handler;
    },
  };

  try {
    return acao({
      botaoMenu,
      menu,
      botaoSair,
      itemPessoas,
      itemSenha,
      secaoPessoas,
      secaoSenha,
      dispararNoDocumento: (evento, payload) => listenersDocumento[evento]?.(payload),
    });
  } finally {
    if (documentAnterior === undefined) {
      delete globalThis.document;
    } else {
      globalThis.document = documentAnterior;
    }
  }
}

/**
 * Menu de navegação: alterna seções (Pessoas / Trocar senha), mantém aria-current,
 * controla o menu mobile (abrir/fechar/Escape) e aciona a saída.
 */
export function testeNavegacao() {
  let casos = 0;

  comDomNavegacao(({
    botaoMenu,
    menu,
    itemPessoas,
    itemSenha,
    secaoPessoas,
    secaoSenha,
  }) => {
    afirmarIgual('pessoas', obterSecaoAtiva(), 'começa com a seção pessoas ativa');
    casos += 1;

    afirmar('abrir menu devolve true', alternarMenu() === true);
    casos += 1;
    afirmar('adiciona classe de menu aberto', menu.classList.contains('menu-navegacao--aberto'));
    casos += 1;
    afirmarIgual('true', botaoMenu.getAttribute('aria-expanded'), 'marca aria-expanded=true ao abrir');
    casos += 1;
    afirmarIgual('Fechar menu', botaoMenu.getAttribute('aria-label'), 'atualiza aria-label ao abrir');
    casos += 1;

    const ativa = selecionarSecao('trocar-senha');
    afirmarIgual('trocar-senha', ativa, 'seleciona a seção trocar-senha');
    casos += 1;
    afirmar('oculta a seção pessoas', secaoPessoas.hidden === true);
    casos += 1;
    afirmar('exibe a seção trocar-senha', secaoSenha.hidden === false);
    casos += 1;
    afirmarIgual('page', itemSenha.getAttribute('aria-current'), 'marca aria-current no item ativo');
    casos += 1;
    afirmarIgual(null, itemPessoas.getAttribute('aria-current'), 'remove aria-current do item anterior');
    casos += 1;
    afirmar('trocar de seção fecha o menu mobile', !menu.classList.contains('menu-navegacao--aberto'));
    casos += 1;
    afirmarIgual('trocar-senha', obterSecaoAtiva(), 'obterSecaoAtiva reflete a seção visível');
    casos += 1;

    const fallback = selecionarSecao('inexistente');
    afirmarIgual('pessoas', fallback, 'seção desconhecida cai para pessoas');
    casos += 1;
    afirmar('reexibe pessoas no fallback', secaoPessoas.hidden === false && secaoSenha.hidden === true);
    casos += 1;
  });

  comDomNavegacao(({
    botaoMenu,
    menu,
    botaoSair,
    itemSenha,
    dispararNoDocumento,
  }) => {
    let secaoNotificada = null;
    let saiu = false;

    configurarNavegacao({
      aoTrocarSecao: (secao) => { secaoNotificada = secao; },
      aoSair: () => { saiu = true; },
    });

    botaoMenu.disparar('click');
    afirmar('clique no botão de menu abre o menu mobile', menu.classList.contains('menu-navegacao--aberto'));
    casos += 1;

    dispararNoDocumento('keydown', { key: 'Escape' });
    afirmar('tecla Escape fecha o menu mobile', !menu.classList.contains('menu-navegacao--aberto'));
    casos += 1;
    afirmar('tecla Escape devolve foco ao botão do menu', botaoMenu.focado === true);
    casos += 1;

    itemSenha.disparar('click');
    afirmarIgual('trocar-senha', secaoNotificada, 'clique no item notifica aoTrocarSecao');
    casos += 1;

    alternarMenu(true);
    botaoSair.disparar('click');
    afirmar('clique em Sair dispara aoSair', saiu === true);
    casos += 1;
    afirmar('clique em Sair fecha o menu mobile', !menu.classList.contains('menu-navegacao--aberto'));
    casos += 1;

    fecharMenu();
    afirmarIgual('false', botaoMenu.getAttribute('aria-expanded'), 'fecharMenu mantém aria-expanded=false');
    casos += 1;
  });

  return casos;
}
