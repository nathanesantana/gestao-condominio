import { ApiError } from '../api.js';
import { PADRAO_POR_PAGINA } from '../paginacaoUrl.js';

/**
 * Percorre páginas de um recurso paginado para montar seletores de vínculo.
 * Fica fora de api.js para manter o cliente HTTP restrito ao transporte (SRP).
 */
async function carregarTodosItens(api) {
  const todos = [];
  let pagina = 1;
  let totalPaginas = 1;

  do {
    const resultado = await api.listar({ pagina, porPagina: 100 });
    todos.push(...resultado.data);
    totalPaginas = resultado.meta.total_paginas ?? 1;
    pagina += 1;
  } while (pagina <= totalPaginas);

  return todos;
}

/**
 * Orquestração do CRUD de unidades habitacionais (SRP + DIP).
 */
export function criarControladorUnidades({
  api,
  moradoresApi,
  ui,
  validar,
  confirmar = (mensagem) => window.confirm(mensagem),
}) {
  let enviando = false;
  let pagina = 1;
  let porPagina = PADRAO_POR_PAGINA;
  let carregadas = false;

  function tratarErro(erro, mensagemPadrao) {
    if (erro instanceof ApiError) {
      ui.mostrarErrosUnidade(erro.fields);
      ui.exibirMensagemUnidade(erro.message, 'erro');
      return;
    }

    console.error(erro);
    ui.exibirMensagemUnidade(mensagemPadrao, 'erro');
  }

  async function atualizarSeletorMoradores() {
    try {
      const moradores = await carregarTodosItens(moradoresApi);
      ui.preencherOpcoesMoradores(moradores);
    } catch (erro) {
      console.error(erro);
    }
  }

  async function carregar() {
    ui.exibirCarregandoUnidades();
    ui.ocultarPaginacaoUnidades();

    try {
      const { data, meta } = await api.listar({ pagina, porPagina });
      pagina = meta.pagina;
      porPagina = meta.por_pagina;
      carregadas = true;

      ui.renderizarTabelaUnidades(
        data,
        { aoEditar: iniciarEdicao, aoRemover: excluir },
        meta.total,
      );
      ui.renderizarPaginacaoUnidades(meta, data.length);
    } catch (erro) {
      ui.renderizarTabelaUnidades(
        [],
        { aoEditar: iniciarEdicao, aoRemover: excluir },
        0,
      );
      ui.ocultarPaginacaoUnidades();
      tratarErro(erro, 'Não foi possível carregar as unidades.');
    }
  }

  async function carregarSeNecessario() {
    if (carregadas) {
      return;
    }

    await Promise.all([atualizarSeletorMoradores(), carregar()]);
  }

  function mudarPagina(novaPagina) {
    if (novaPagina === pagina || novaPagina < 1) {
      return;
    }

    pagina = novaPagina;
    carregar();
  }

  function mudarPorPagina(novoLimite) {
    if (novoLimite === porPagina) {
      return;
    }

    porPagina = novoLimite;
    pagina = 1;
    carregar();
  }

  async function iniciarEdicao(id) {
    try {
      const unidade = await api.buscar(id);
      ui.iniciarEdicaoUnidade(unidade);
      ui.exibirMensagemUnidade(
        `Editando a unidade ${unidade.bloco} - Apto ${unidade.numero_apartamento}.`,
        'info',
      );
    } catch (erro) {
      tratarErro(erro, 'Não foi possível carregar a unidade.');
    }
  }

  async function salvar(evento) {
    evento.preventDefault();

    if (enviando) {
      return;
    }

    const dados = ui.obterDadosUnidade();
    const erros = validar(dados);

    if (Object.keys(erros).length > 0) {
      ui.mostrarErrosUnidade(erros);
      ui.exibirMensagemUnidade('Revise os campos destacados antes de enviar.', 'erro');
      return;
    }

    ui.limparErrosUnidade();
    const id = ui.obterIdUnidadeEmEdicao();
    const payload = {
      bloco: dados.bloco,
      numero_apartamento: dados.numero_apartamento,
      andar: Number(dados.andar),
      id_morador: Number(dados.id_morador),
    };

    enviando = true;
    ui.definirEnvioUnidadeEmAndamento(true);

    try {
      if (id === null) {
        await api.criar(payload);
        ui.exibirMensagemUnidade('Unidade cadastrada com sucesso.', 'sucesso');
      } else {
        await api.atualizar(id, payload);
        ui.exibirMensagemUnidade('Unidade atualizada com sucesso.', 'sucesso');
      }

      ui.limparFormularioUnidade();
      await carregar();
    } catch (erro) {
      tratarErro(erro, 'Não foi possível salvar a unidade.');
    } finally {
      enviando = false;
      ui.definirEnvioUnidadeEmAndamento(false);
    }
  }

  async function excluir(unidade) {
    if (!confirmar(`Excluir a unidade "${unidade.bloco} - Apto ${unidade.numero_apartamento}"?`)) {
      return;
    }

    try {
      await api.remover(unidade.id);

      if (ui.obterIdUnidadeEmEdicao() === unidade.id) {
        ui.limparFormularioUnidade();
      }

      ui.exibirMensagemUnidade('Unidade excluída com sucesso.', 'sucesso');
      await carregar();
    } catch (erro) {
      tratarErro(erro, 'Não foi possível excluir a unidade.');
    }
  }

  function iniciar() {
    ui.aoSubmeterUnidade(salvar);
    ui.aoCancelarEdicaoUnidade(() => {
      ui.limparFormularioUnidade();
      ui.exibirMensagemUnidade('Edição cancelada.', 'info');
    });
    ui.configurarEventosDeUnidade();

    ui.configurarPaginacaoUnidades({
      aoMudarPagina: mudarPagina,
      aoMudarPorPagina: mudarPorPagina,
    });
  }

  return {
    iniciar,
    carregar,
    carregarSeNecessario,
    atualizarSeletorMoradores,
    foiCarregada: () => carregadas,
  };
}
