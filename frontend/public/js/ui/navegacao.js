/**
 * Navegação principal da aplicação: troca de seções, menu responsivo no mobile
 * e acionamento da saída. Consulta o DOM sob demanda (sem efeito colateral no import).
 */

const SECAO_PADRAO = 'pessoas';
const CLASSE_MENU_ABERTO = 'menu-navegacao--aberto';
const CLASSE_ITEM_ATIVO = 'menu-item--ativo';

function elemento(seletor) {
  return document.querySelector(seletor);
}

function elementos(seletor) {
  return Array.from(document.querySelectorAll(seletor));
}

export function alternarMenu(forcarEstado) {
  const botao = elemento('#botao-menu');
  const menu = elemento('#menu-navegacao');

  if (!botao || !menu) {
    return false;
  }

  const abertoAtual = menu.classList.contains(CLASSE_MENU_ABERTO);
  const proximoEstado = typeof forcarEstado === 'boolean' ? forcarEstado : !abertoAtual;

  menu.classList.toggle(CLASSE_MENU_ABERTO, proximoEstado);
  botao.setAttribute('aria-expanded', String(proximoEstado));
  botao.setAttribute('aria-label', proximoEstado ? 'Fechar menu' : 'Abrir menu');

  return proximoEstado;
}

export function fecharMenu() {
  return alternarMenu(false);
}

export function selecionarSecao(secao) {
  const secoes = elementos('[data-secao-conteudo]');
  const destinoExiste = secoes.some((item) => item.getAttribute('data-secao-conteudo') === secao);
  const ativa = destinoExiste ? secao : SECAO_PADRAO;

  secoes.forEach((conteudo) => {
    const corresponde = conteudo.getAttribute('data-secao-conteudo') === ativa;
    conteudo.hidden = !corresponde;
  });

  elementos('[data-secao]').forEach((botao) => {
    const corresponde = botao.getAttribute('data-secao') === ativa;
    botao.classList.toggle(CLASSE_ITEM_ATIVO, corresponde);

    if (corresponde) {
      botao.setAttribute('aria-current', 'page');
    } else {
      botao.removeAttribute('aria-current');
    }
  });

  fecharMenu();

  return ativa;
}

export function obterSecaoAtiva() {
  const visivel = elementos('[data-secao-conteudo]').find((conteudo) => !conteudo.hidden);

  return visivel?.getAttribute('data-secao-conteudo') ?? SECAO_PADRAO;
}

export function configurarNavegacao({ aoTrocarSecao, aoSair } = {}) {
  const botaoMenu = elemento('#botao-menu');
  const botaoSair = elemento('#botao-sair');

  botaoMenu?.addEventListener('click', () => {
    alternarMenu();
  });

  elementos('[data-secao]').forEach((botao) => {
    botao.addEventListener('click', () => {
      const ativa = selecionarSecao(botao.getAttribute('data-secao'));
      aoTrocarSecao?.(ativa);
    });
  });

  botaoSair?.addEventListener('click', () => {
    fecharMenu();
    aoSair?.();
  });

  document.addEventListener('keydown', (evento) => {
    if (evento.key !== 'Escape') {
      return;
    }

    const menu = elemento('#menu-navegacao');
    if (menu?.classList.contains(CLASSE_MENU_ABERTO)) {
      fecharMenu();
      botaoMenu?.focus();
    }
  });
}
