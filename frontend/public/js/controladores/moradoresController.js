import { ApiError } from '../api.js';
import { PADRAO_POR_PAGINA } from '../paginacaoUrl.js';

/**
 * Orquestração do CRUD de moradores (SRP + DIP).
 * Recebe API, camada de UI, validador e sincronizador de URL por injeção.
 */
export function criarControladorMoradores({
  api,
  ui,
  validar,
  urlPaginacao,
  estaAtivo = () => true,
  aoSincronizarUrl = () => {},
  aoAlterarLista = async () => {},
  confirmar = (mensagem) => window.confirm(mensagem),
}) {
  let enviando = false;
  let pagina = 1;
  let porPagina = PADRAO_POR_PAGINA;

  function tratarErro(erro, mensagemPadrao) {
    if (erro instanceof ApiError) {
      ui.mostrarErros(erro.fields);
      ui.exibirMensagem(erro.message, 'erro');
      return;
    }

    console.error(erro);
    ui.exibirMensagem(mensagemPadrao, 'erro');
  }

  async function carregar() {
    ui.exibirCarregando();
    ui.ocultarPaginacao();

    try {
      const { data, meta } = await api.listar({ pagina, porPagina });
      pagina = meta.pagina;
      porPagina = meta.por_pagina;

      if (estaAtivo()) {
        urlPaginacao.escrever({ pagina, porPagina });
        aoSincronizarUrl();
      }

      ui.renderizarTabela(data, { aoEditar: iniciarEdicao, aoRemover: excluir }, meta.total);
      ui.renderizarPaginacao(meta, data.length);
    } catch (erro) {
      ui.renderizarTabela([], { aoEditar: iniciarEdicao, aoRemover: excluir }, 0);
      ui.ocultarPaginacao();
      tratarErro(erro, 'Não foi possível carregar os cadastros.');
    }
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
      const morador = await api.buscar(id);
      ui.iniciarEdicao(morador);
      ui.exibirMensagem(`Editando o cadastro de ${morador.nome}.`, 'info');
    } catch (erro) {
      tratarErro(erro, 'Não foi possível carregar o cadastro.');
    }
  }

  async function salvar(evento) {
    evento.preventDefault();

    if (enviando) {
      return;
    }

    const dados = ui.obterDadosFormulario();
    const erros = validar(dados);

    if (Object.keys(erros).length > 0) {
      ui.mostrarErros(erros);
      ui.exibirMensagem('Revise os campos destacados antes de enviar.', 'erro');
      return;
    }

    ui.limparErros();
    const id = ui.obterIdEmEdicao();

    enviando = true;
    ui.definirEnvioEmAndamento(true);

    try {
      if (id === null) {
        await api.criar(dados);
        ui.exibirMensagem('Morador cadastrado com sucesso.', 'sucesso');
      } else {
        await api.atualizar(id, dados);
        ui.exibirMensagem('Cadastro atualizado com sucesso.', 'sucesso');
      }

      ui.limparFormulario();
      await Promise.all([carregar(), aoAlterarLista({ atualizarUnidades: true })]);
    } catch (erro) {
      tratarErro(erro, 'Não foi possível salvar o cadastro.');
    } finally {
      enviando = false;
      ui.definirEnvioEmAndamento(false);
    }
  }

  async function excluir(morador) {
    if (!confirmar(`Excluir o cadastro de "${morador.nome}"?`)) {
      return;
    }

    try {
      await api.remover(morador.id);

      if (ui.obterIdEmEdicao() === morador.id) {
        ui.limparFormulario();
      }

      ui.exibirMensagem('Cadastro excluído com sucesso.', 'sucesso');
      await Promise.all([carregar(), aoAlterarLista({ atualizarUnidades: false })]);
    } catch (erro) {
      tratarErro(erro, 'Não foi possível excluir o cadastro.');
    }
  }

  function iniciar() {
    ({ pagina, porPagina } = urlPaginacao.ler());

    ui.aoSubmeter(salvar);
    ui.aoCancelarEdicao(() => {
      ui.limparFormulario();
      ui.exibirMensagem('Edição cancelada.', 'info');
    });
    ui.configurarEventosDeFormulario();

    ui.configurarPaginacao({
      aoMudarPagina: mudarPagina,
      aoMudarPorPagina: mudarPorPagina,
    });
  }

  return { iniciar, carregar };
}
