/**
 * Navegação por abas e sincronização com o hash da URL.
 * Separado de app.js (SRP) e com document/window injetáveis (DIP).
 */

export function resolverSecao(valor, secoes = ['moradores', 'unidades'], padrao = 'moradores') {
  const limpo = String(valor ?? '').replace(/^#/, '');

  return secoes.includes(limpo) ? limpo : padrao;
}

export function criarNavegacaoAbas({
  secoes = ['moradores', 'unidades'],
  padrao = 'moradores',
  doc = globalThis.document,
  win = globalThis.window,
} = {}) {
  let secaoAtual = padrao;

  function secaoDoHash() {
    return resolverSecao(win?.location?.hash ?? '', secoes, padrao);
  }

  function atualizarDom(secao) {
    if (!doc) {
      return;
    }

    doc.querySelectorAll('[data-secao-crud]').forEach((bloco) => {
      bloco.hidden = bloco.getAttribute('data-secao-crud') !== secao;
    });

    doc.querySelectorAll('[data-aba]').forEach((botao) => {
      const ativa = botao.getAttribute('data-aba') === secao;
      botao.classList.toggle('topo-aba--ativa', ativa);

      if (ativa) {
        botao.setAttribute('aria-current', 'page');
      } else {
        botao.removeAttribute('aria-current');
      }
    });
  }

  function sincronizarHash(secao = secaoAtual) {
    if (!win?.location || !win?.history) {
      return;
    }

    const destinoHash = `#${secao}`;

    if (win.location.hash !== destinoHash) {
      win.history.replaceState(
        null,
        '',
        `${win.location.pathname}${win.location.search}${destinoHash}`,
      );
    }
  }

  function ativar(secao, { atualizarHash = true } = {}) {
    secaoAtual = resolverSecao(secao, secoes, padrao);
    atualizarDom(secaoAtual);

    if (atualizarHash) {
      sincronizarHash(secaoAtual);
    }

    return secaoAtual;
  }

  function configurar(aoMudar) {
    doc?.querySelectorAll('[data-aba]').forEach((botao) => {
      botao.addEventListener('click', () => {
        const escolhida = ativar(botao.getAttribute('data-aba'));
        aoMudar?.(escolhida);
      });
    });

    doc?.querySelector('#botao-inicio')?.addEventListener('click', (evento) => {
      evento.preventDefault();
      const escolhida = ativar(padrao);
      aoMudar?.(escolhida);
    });

    win?.addEventListener('hashchange', () => {
      const escolhida = ativar(secaoDoHash(), { atualizarHash: false });
      aoMudar?.(escolhida);
    });
  }

  return {
    secaoAtual: () => secaoAtual,
    secaoDoHash,
    sincronizarHash,
    ativar,
    configurar,
  };
}
