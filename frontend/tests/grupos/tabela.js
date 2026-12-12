import { exibirCarregando, renderizarTabela } from '../../public/js/ui/tabela.js';
import { afirmar, afirmarIgual } from '../assertivas.js';

/** Elemento mínimo para exercitar tabela.js no Node, sem jsdom. */
function criarElemento(tag) {
  return {
    tagName: tag.toUpperCase(),
    className: '',
    textContent: '',
    hidden: false,
    colSpan: 1,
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

function comDomFalso(acao) {
  const corpoTabela = criarElemento('tbody');
  const estadoVazio = criarElemento('p');
  const contador = criarElemento('p');
  const elementos = {
    '#corpo-tabela': corpoTabela,
    '#estado-vazio': estadoVazio,
    '#contador': contador,
  };

  const documentAnterior = globalThis.document;
  globalThis.document = {
    querySelector: (seletor) => elementos[seletor] ?? null,
    createElement: criarElemento,
  };

  try {
    return acao({ corpoTabela, estadoVazio, contador });
  } finally {
    if (documentAnterior === undefined) {
      delete globalThis.document;
    } else {
      globalThis.document = documentAnterior;
    }
  }
}

/**
 * Tabela responsiva: cada célula recebe o atributo `data-rotulo` usado pelos
 * cards no mobile, o estado de carregamento tem classe própria e as ações
 * mantêm rótulos acessíveis e callbacks funcionais.
 */
export function testeTabela() {
  let casos = 0;

  comDomFalso(({ corpoTabela, estadoVazio, contador }) => {
    exibirCarregando();

    afirmarIgual(1, corpoTabela.children.length, 'carregamento renderiza uma única linha');
    casos += 1;
    afirmarIgual('linha-carregando', corpoTabela.children[0].className, 'linha de carregamento recebe classe própria');
    casos += 1;
    afirmarIgual(5, corpoTabela.children[0].children[0].colSpan, 'célula de carregamento ocupa as 5 colunas');
    casos += 1;
    afirmar('estado vazio fica oculto durante o carregamento', estadoVazio.hidden === true);
    casos += 1;
    afirmarIgual('', contador.textContent, 'contador fica vazio durante o carregamento');
    casos += 1;
  });

  comDomFalso(({ corpoTabela, estadoVazio, contador }) => {
    renderizarTabela([], { aoEditar: () => {}, aoRemover: () => {} });

    afirmarIgual(0, corpoTabela.children.length, 'lista vazia não renderiza linhas');
    casos += 1;
    afirmar('estado vazio aparece quando não há cadastros', estadoVazio.hidden === false);
    casos += 1;
    afirmarIgual('0 moradores cadastrados.', contador.textContent, 'contador no plural para zero moradores');
    casos += 1;
  });

  comDomFalso(({ corpoTabela, estadoVazio, contador }) => {
    let idEditado = null;
    let moradorRemovido = null;

    const morador = {
      id: 7,
      nome: 'Maria da Silva',
      cpf: '52998224725',
      rg: '12.345.678-9',
      nome_genitora: 'Ana da Silva',
    };

    renderizarTabela([morador], {
      aoEditar: (id) => { idEditado = id; },
      aoRemover: (alvo) => { moradorRemovido = alvo; },
    });

    afirmar('estado vazio fica oculto quando há cadastros', estadoVazio.hidden === true);
    casos += 1;
    afirmarIgual('1 morador cadastrado.', contador.textContent, 'contador no singular para 1 morador');
    casos += 1;

    const linha = corpoTabela.children[0];
    const celulas = linha.children;
    afirmarIgual(5, celulas.length, 'linha renderiza 5 células');
    casos += 1;

    afirmarIgual(
      ['Nome', 'CPF', 'RG', 'Nome da genitora', 'Ações'],
      celulas.map((celula) => celula.attributes['data-rotulo']),
      'cada célula leva data-rotulo para o layout em cards no mobile',
    );
    casos += 1;

    afirmarIgual('celula-nome', celulas[0].className, 'célula do nome recebe classe de destaque');
    casos += 1;
    afirmarIgual('529.982.247-25', celulas[1].textContent, 'CPF é formatado na tabela');
    casos += 1;
    afirmarIgual('celula-documento', celulas[1].className, 'CPF recebe classe de documento');
    casos += 1;
    afirmarIgual('celula-acoes', celulas[4].className, 'célula de ações recebe classe própria');
    casos += 1;

    const [botaoEditar, botaoRemover] = celulas[4].children[0].children;
    botaoEditar.listeners.click();
    botaoRemover.listeners.click();

    afirmarIgual(7, idEditado, 'botão Editar dispara aoEditar com o id do morador');
    casos += 1;
    afirmarIgual(morador, moradorRemovido, 'botão Excluir dispara aoRemover com o morador');
    casos += 1;

    renderizarTabela([morador], { aoEditar: () => {}, aoRemover: () => {} }, 25);
    afirmarIgual('25 moradores cadastrados.', contador.textContent, 'contador exibe o total geral quando paginado');
    casos += 1;
  });

  return casos;
}
