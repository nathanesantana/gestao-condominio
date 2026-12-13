import { criarUnidadesApi } from '../../public/js/api.js';
import { criarNavegacaoAbas, resolverSecao } from '../../public/js/navegacaoAbas.js';
import {
  formatarAndar,
  preencherOpcoesMoradores,
  renderizarTabelaUnidades,
} from '../../public/js/ui/unidades.js';
import { validarUnidade } from '../../public/js/validadorUnidade.js';
import { afirmar, afirmarIgual } from '../assertivas.js';

function criarElemento(tag) {
  return {
    tagName: tag.toUpperCase(),
    className: '',
    textContent: '',
    hidden: false,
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
  };
}

function comDomUnidades(acao) {
  const selectMorador = criarElemento('select');
  const corpoTabela = criarElemento('tbody');
  const estadoVazio = criarElemento('p');
  const contador = criarElemento('p');
  const elementos = {
    '#unidade-morador': selectMorador,
    '#corpo-tabela-unidades': corpoTabela,
    '#estado-vazio-unidades': estadoVazio,
    '#contador-unidades': contador,
  };

  const documentAnterior = globalThis.document;
  globalThis.document = {
    querySelector: (seletor) => elementos[seletor] ?? null,
    createElement: criarElemento,
  };

  try {
    return acao({ selectMorador, corpoTabela, estadoVazio, contador });
  } finally {
    if (documentAnterior === undefined) {
      delete globalThis.document;
    } else {
      globalThis.document = documentAnterior;
    }
  }
}

export async function testeUnidades() {
  let casos = 0;

  // Validação de unidade
  afirmarIgual(
    {},
    validarUnidade({ bloco: 'Bloco A', numero_apartamento: '102', andar: '1', id_morador: '9' }),
    'aceita unidade válida',
  );
  casos += 1;
  afirmarIgual(
    {},
    validarUnidade({ bloco: 'A', numero_apartamento: '01', andar: '0', id_morador: '1' }),
    'aceita andar 0 (térreo)',
  );
  casos += 1;
  afirmarIgual(
    { andar: 'O andar deve ser um número inteiro não negativo.' },
    validarUnidade({ bloco: 'A', numero_apartamento: '101', andar: '-1', id_morador: '1' }),
    'recusa andar negativo',
  );
  casos += 1;
  afirmarIgual(
    { andar: 'O andar deve ser um número inteiro não negativo.' },
    validarUnidade({ bloco: 'A', numero_apartamento: '101', andar: '1.5', id_morador: '1' }),
    'recusa andar decimal',
  );
  casos += 1;
  afirmarIgual(
    { bloco: 'O bloco deve ter no máximo 20 caracteres.' },
    validarUnidade({ bloco: 'A'.repeat(21), numero_apartamento: '101', andar: '1', id_morador: '1' }),
    'recusa bloco acima de 20 caracteres',
  );
  casos += 1;
  afirmarIgual(
    ['bloco', 'numero_apartamento', 'andar', 'id_morador'],
    Object.keys(validarUnidade({ bloco: '', numero_apartamento: '', andar: '', id_morador: '' })),
    'exige os quatro campos da unidade',
  );
  casos += 1;

  // Formatação de andar
  afirmarIgual('Térreo', formatarAndar(0), 'andar 0 formata como Térreo');
  casos += 1;
  afirmarIgual('1º', formatarAndar(1), 'andar 1 formata como 1º');
  casos += 1;

  // Cliente HTTP de unidades
  let urlCapturada = '';
  const api = criarUnidadesApi({
    baseUrl: 'http://api.teste',
    fetchImpl: async (url) => {
      urlCapturada = url;
      return {
        ok: true,
        status: 200,
        json: async () => ({
          data: [{ id: 1, bloco: 'Bloco A', numero_apartamento: '101', andar: 1, id_morador: 9, nome_morador: 'Ana Clara' }],
          meta: { total: 1, pagina: 1, por_pagina: 10, total_paginas: 1, tem_anterior: false, tem_proxima: false },
        }),
      };
    },
  });

  const resposta = await api.listar({ pagina: 2, porPagina: 5 });
  afirmarIgual('http://api.teste/unidades?pagina=2&por_pagina=5', urlCapturada, 'unidadesApi consulta /unidades com paginação');
  casos += 1;
  afirmarIgual('Bloco A', resposta.data[0].bloco, 'unidadesApi devolve itens da página');
  casos += 1;

  // Renderização do seletor e da tabela responsiva de unidades
  comDomUnidades(({ selectMorador, corpoTabela, estadoVazio, contador }) => {
    preencherOpcoesMoradores([
      { id: 9, nome: 'Ana Clara' },
      { id: 10, nome: 'Bruno Henrique' },
    ]);

    afirmarIgual(3, selectMorador.children.length, 'seletor inclui opção padrão + moradores');
    casos += 1;
    afirmarIgual('9', selectMorador.children[1].value, 'opção do seletor usa o id do morador');
    casos += 1;

    let idEditado = null;
    let unidadeRemovida = null;
    const unidade = {
      id: 3,
      bloco: 'Bloco A',
      numero_apartamento: '102',
      andar: 1,
      id_morador: 9,
      nome_morador: 'Ana Clara',
    };

    renderizarTabelaUnidades([unidade], {
      aoEditar: (id) => { idEditado = id; },
      aoRemover: (alvo) => { unidadeRemovida = alvo; },
    }, 1);

    afirmar('estado vazio oculto quando há unidades', estadoVazio.hidden === true);
    casos += 1;
    afirmarIgual('Total: 1 unidade', contador.textContent, 'contador no singular para 1 unidade');
    casos += 1;

    const celulas = corpoTabela.children[0].children;
    afirmarIgual(
      ['Bloco', 'Apartamento', 'Andar', 'Responsável', 'Ações'],
      celulas.map((celula) => celula.attributes['data-rotulo']),
      'células de unidade levam data-rotulo para cards mobile',
    );
    casos += 1;
    afirmarIgual('1º', celulas[2].textContent, 'exibe andar formatado');
    casos += 1;
    afirmarIgual('Ana Clara', celulas[3].textContent, 'exibe nome do morador responsável');
    casos += 1;

    const [botaoEditar, botaoRemover] = celulas[4].children[0].children;
    botaoEditar.listeners.click();
    botaoRemover.listeners.click();
    afirmarIgual(3, idEditado, 'botão Editar da unidade chama aoEditar');
    casos += 1;
    afirmarIgual(unidade, unidadeRemovida, 'botão Excluir da unidade chama aoRemover');
    casos += 1;
  });

  // Navegação por abas/hash desacoplada com document/window injetáveis (SRP + DIP)
  afirmarIgual('unidades', resolverSecao('#unidades'), 'resolverSecao aceita #unidades');
  casos += 1;
  afirmarIgual('moradores', resolverSecao('#inexistente'), 'resolverSecao cai no padrão para hash desconhecido');
  casos += 1;

  const historico = [];
  const winFake = {
    location: { pathname: '/', search: '', hash: '#unidades' },
    history: { replaceState: (_s, _t, url) => historico.push(url) },
    listeners: {},
    addEventListener(evento, fn) {
      this.listeners[evento] = fn;
    },
  };
  const blocos = [
    { hidden: false, getAttribute: () => 'moradores' },
    { hidden: false, getAttribute: () => 'unidades' },
  ];
  const abas = [
    {
      getAttribute: () => 'moradores',
      classList: { toggle: () => {} },
      attributes: {},
      setAttribute(k, v) { this.attributes[k] = v; },
      removeAttribute(k) { delete this.attributes[k]; },
      addEventListener() {},
    },
    {
      getAttribute: () => 'unidades',
      classList: { toggle: () => {} },
      attributes: {},
      setAttribute(k, v) { this.attributes[k] = v; },
      removeAttribute(k) { delete this.attributes[k]; },
      addEventListener() {},
    },
  ];
  const docFake = {
    querySelectorAll: (seletor) => (seletor === '[data-secao-crud]' ? blocos : abas),
    querySelector: () => null,
  };

  const nav = criarNavegacaoAbas({ doc: docFake, win: winFake });
  afirmarIgual('unidades', nav.secaoDoHash(), 'lê seção inicial do hash injetado');
  casos += 1;
  nav.ativar('unidades', { atualizarHash: false });
  afirmar('oculta bloco de moradores quando unidades está ativa', blocos[0].hidden === true && blocos[1].hidden === false);
  casos += 1;
  nav.ativar('moradores');
  afirmarIgual(['/#moradores'], historico, 'sincroniza hash via history injetado');
  casos += 1;

  return casos;
}
