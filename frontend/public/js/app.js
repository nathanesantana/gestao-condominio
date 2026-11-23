import { ApiError, pessoasApi } from './api.js';
import { validarPessoa, validarTrocaSenha } from './validador.js';
import * as ui from './ui.js';

/**
 * Trava de envio: a validação roda no cliente, mas o envio é assíncrono,
 * e dois toques no botão (ou Enter repetido) disparariam dois POSTs.
 * Enquanto um envio está em curso, os seguintes são ignorados — não
 * enfileirados — e o botão fica desabilitado para o usuário ver o estado.
 */
let enviando = false;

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

  try {
    const pessoas = await pessoasApi.listar();
    ui.renderizarTabela(pessoas, { aoEditar: iniciarEdicao, aoRemover: excluirPessoa });
  } catch (erro) {
    ui.renderizarTabela([], { aoEditar: iniciarEdicao, aoRemover: excluirPessoa });
    tratarErro(erro, 'Não foi possível carregar os cadastros.');
  }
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

function secaoDoHash() {
  return window.location.hash.replace(/^#/, '') || 'pessoas';
}

function sincronizarHash(secao) {
  const destino = `#${secao}`;

  if (window.location.hash !== destino) {
    window.history.replaceState(null, '', destino);
  }
}

function navegarPara(secao) {
  const ativa = ui.selecionarSecao(secao);
  sincronizarHash(ativa);

  if (ativa === 'trocar-senha') {
    ui.limparErrosSenha();
    ui.limparMensagemSenha();
  }
}

function salvarTrocaSenha(evento) {
  evento.preventDefault();

  const dados = ui.obterDadosTrocaSenha();
  const erros = validarTrocaSenha(dados);

  if (Object.keys(erros).length > 0) {
    ui.mostrarErrosSenha(erros);
    ui.exibirMensagemSenha('Revise os campos destacados antes de continuar.', 'erro');
    return;
  }

  ui.limparFormularioSenha();
  ui.exibirMensagemSenha(
    'Dados validados. A alteração de senha na API será ativada junto com o módulo de login.',
    'info',
  );
}

function sair() {
  const aviso = 'O encerramento de sessão será ativado quando o login for implementado.';

  if (ui.obterSecaoAtiva() === 'trocar-senha') {
    ui.exibirMensagemSenha(aviso, 'info');
    return;
  }

  ui.exibirMensagem(aviso, 'info');
}

function iniciar() {
  ui.configurarNavegacao({
    aoTrocarSecao: (secao) => {
      sincronizarHash(secao);

      if (secao === 'trocar-senha') {
        ui.limparErrosSenha();
        ui.limparMensagemSenha();
      }
    },
    aoSair: sair,
  });

  window.addEventListener('hashchange', () => {
    ui.selecionarSecao(secaoDoHash());
  });

  ui.aoSubmeter(salvar);
  ui.aoCancelarEdicao(() => {
    ui.limparFormulario();
    ui.exibirMensagem('Edição cancelada.', 'info');
  });
  ui.configurarEventosDeFormulario();

  ui.aoSubmeterTrocaSenha(salvarTrocaSenha);
  ui.aoVoltarParaPessoas(() => navegarPara('pessoas'));
  ui.configurarEventosDeSenha();

  ui.selecionarSecao(secaoDoHash());
  carregarPessoas();
}

iniciar();
