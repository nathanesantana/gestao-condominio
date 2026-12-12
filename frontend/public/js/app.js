import { ApiError, moradoresApi } from './api.js';
import { PADRAO_POR_PAGINA, criarSincronizadorUrl } from './paginacaoUrl.js';
import { validarMorador } from './validador.js';
import * as ui from './ui.js';

const urlPaginacao = criarSincronizadorUrl();

/**
 * Trava de envio: a validação roda no cliente, mas o envio é assíncrono,
 * e dois toques no botão (ou Enter repetido) disparariam dois POSTs.
 * Enquanto um envio está em curso, os seguintes são ignorados — não
 * enfileirados — e o botão fica desabilitado para o usuário ver o estado.
 */
let enviando = false;
let paginaAtual = 1;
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

async function carregarMoradores() {
  ui.exibirCarregando();
  ui.ocultarPaginacao();

  try {
    const { data, meta } = await moradoresApi.listar({ pagina: paginaAtual, porPagina });
    paginaAtual = meta.pagina;
    porPagina = meta.por_pagina;
    urlPaginacao.escrever({ pagina: paginaAtual, porPagina });

    ui.renderizarTabela(data, { aoEditar: iniciarEdicao, aoRemover: excluirMorador }, meta.total);
    ui.renderizarPaginacao(meta, data.length);
  } catch (erro) {
    ui.renderizarTabela([], { aoEditar: iniciarEdicao, aoRemover: excluirMorador }, 0);
    ui.ocultarPaginacao();
    tratarErro(erro, 'Não foi possível carregar os cadastros.');
  }
}

function mudarPagina(novaPagina) {
  if (novaPagina === paginaAtual || novaPagina < 1) {
    return;
  }

  paginaAtual = novaPagina;
  carregarMoradores();
}

function mudarPorPagina(novoLimite) {
  if (novoLimite === porPagina) {
    return;
  }

  porPagina = novoLimite;
  paginaAtual = 1;
  carregarMoradores();
}

async function iniciarEdicao(id) {
  try {
    const morador = await moradoresApi.buscar(id);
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
  const erros = validarMorador(dados);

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
      await moradoresApi.criar(dados);
      ui.exibirMensagem('Morador cadastrado com sucesso.', 'sucesso');
    } else {
      await moradoresApi.atualizar(id, dados);
      ui.exibirMensagem('Cadastro atualizado com sucesso.', 'sucesso');
    }

    ui.limparFormulario();
    await carregarMoradores();
  } catch (erro) {
    tratarErro(erro, 'Não foi possível salvar o cadastro.');
  } finally {
    enviando = false;
    ui.definirEnvioEmAndamento(false);
  }
}

async function excluirMorador(morador) {
  const confirmado = window.confirm(`Excluir o cadastro de "${morador.nome}"?`);

  if (!confirmado) {
    return;
  }

  try {
    await moradoresApi.remover(morador.id);

    if (ui.obterIdEmEdicao() === morador.id) {
      ui.limparFormulario();
    }

    ui.exibirMensagem('Cadastro excluído com sucesso.', 'sucesso');
    await carregarMoradores();
  } catch (erro) {
    tratarErro(erro, 'Não foi possível excluir o cadastro.');
  }
}

function iniciar() {
  ({ pagina: paginaAtual, porPagina } = urlPaginacao.ler());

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

  carregarMoradores();
}

iniciar();
