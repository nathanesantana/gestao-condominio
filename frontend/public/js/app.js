import { ApiError, pessoasApi } from './api.js';
import { PADRAO_POR_PAGINA, criarSincronizadorUrl } from './paginacaoUrl.js';
import { validarPessoa } from './validador.js';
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

async function carregarPessoas() {
  ui.exibirCarregando();
  ui.ocultarPaginacao();

  try {
    const { data, meta } = await pessoasApi.listar({ pagina: paginaAtual, porPagina });
    paginaAtual = meta.pagina;
    porPagina = meta.por_pagina;
    urlPaginacao.escrever({ pagina: paginaAtual, porPagina });

    ui.renderizarTabela(data, { aoEditar: iniciarEdicao, aoRemover: excluirPessoa }, meta.total);
    ui.renderizarPaginacao(meta, data.length);
  } catch (erro) {
    ui.renderizarTabela([], { aoEditar: iniciarEdicao, aoRemover: excluirPessoa }, 0);
    ui.ocultarPaginacao();
    tratarErro(erro, 'Não foi possível carregar os cadastros.');
  }
}

function mudarPagina(novaPagina) {
  if (novaPagina === paginaAtual || novaPagina < 1) {
    return;
  }

  paginaAtual = novaPagina;
  carregarPessoas();
}

function mudarPorPagina(novoLimite) {
  if (novoLimite === porPagina) {
    return;
  }

  porPagina = novoLimite;
  paginaAtual = 1;
  carregarPessoas();
}

async function iniciarEdicao(id) {
  try {
    const pessoa = await pessoasApi.buscar(id);
    ui.iniciarEdicao(pessoa);
    ui.exibirMensagem(`Editando o cadastro de ${pessoa.nome}.`, 'info');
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
  const erros = validarPessoa(dados);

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
      await pessoasApi.criar(dados);
      ui.exibirMensagem('Pessoa cadastrada com sucesso.', 'sucesso');
    } else {
      await pessoasApi.atualizar(id, dados);
      ui.exibirMensagem('Cadastro atualizado com sucesso.', 'sucesso');
    }

    ui.limparFormulario();
    await carregarPessoas();
  } catch (erro) {
    tratarErro(erro, 'Não foi possível salvar o cadastro.');
  } finally {
    enviando = false;
    ui.definirEnvioEmAndamento(false);
  }
}

async function excluirPessoa(pessoa) {
  const confirmado = window.confirm(`Excluir o cadastro de "${pessoa.nome}"?`);

  if (!confirmado) {
    return;
  }

  try {
    await pessoasApi.remover(pessoa.id);

    if (ui.obterIdEmEdicao() === pessoa.id) {
      ui.limparFormulario();
    }

    ui.exibirMensagem('Cadastro excluído com sucesso.', 'sucesso');
    await carregarPessoas();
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

  carregarPessoas();
}

iniciar();
