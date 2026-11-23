/**
 * Formulário da tela "Trocar senha": leitura, erros por campo e feedback.
 * Consulta o DOM sob demanda (sem efeito colateral no import).
 */

function elemento(seletor) {
  return document.querySelector(seletor);
}

function camposSenha() {
  return {
    senha_atual: elemento('#senha-atual'),
    nova_senha: elemento('#nova-senha'),
    confirmar_senha: elemento('#confirmar-senha'),
  };
}

export function obterDadosTrocaSenha() {
  const entradas = camposSenha();

  return {
    senha_atual: entradas.senha_atual.value,
    nova_senha: entradas.nova_senha.value,
    confirmar_senha: entradas.confirmar_senha.value,
  };
}

export function limparFormularioSenha() {
  elemento('#form-trocar-senha')?.reset();
  limparErrosSenha();
}

export function mostrarErrosSenha(erros) {
  const entradas = camposSenha();
  limparErrosSenha();
  let primeiroCampo = null;

  Object.entries(erros).forEach(([campo, mensagem]) => {
    const entrada = entradas[campo];
    const textoErro = document.querySelector(`[data-erro-senha-de="${campo}"]`);

    if (textoErro) {
      textoErro.textContent = mensagem;
      textoErro.hidden = false;
    }

    if (entrada) {
      entrada.classList.add('campo-invalido');
      entrada.setAttribute('aria-invalid', 'true');
      primeiroCampo ??= entrada;
    }
  });

  primeiroCampo?.focus();
}

export function limparErrosSenha() {
  Object.values(camposSenha()).forEach((entrada) => {
    entrada?.classList.remove('campo-invalido');
    entrada?.removeAttribute('aria-invalid');
  });

  document.querySelectorAll('[data-erro-senha-de]').forEach((textoErro) => {
    textoErro.textContent = '';
    textoErro.hidden = true;
  });
}

export function exibirMensagemSenha(texto, tipo = 'info') {
  const area = elemento('#mensagem-senha');

  if (!area) {
    return;
  }

  area.textContent = texto;
  area.className = `mensagem mensagem--${tipo}`;
  area.hidden = false;
}

export function limparMensagemSenha() {
  const area = elemento('#mensagem-senha');

  if (!area) {
    return;
  }

  area.textContent = '';
  area.hidden = true;
}

export function aoSubmeterTrocaSenha(handler) {
  elemento('#form-trocar-senha')?.addEventListener('submit', handler);
}

export function aoVoltarParaPessoas(handler) {
  elemento('#botao-voltar-pessoas')?.addEventListener('click', handler);
}

export function configurarEventosDeSenha() {
  const entradas = camposSenha();

  Object.entries(entradas).forEach(([campo, entrada]) => {
    entrada?.addEventListener('input', () => limparErroCampoSenha(campo));
  });
}

function limparErroCampoSenha(campo) {
  const entrada = camposSenha()[campo];
  const textoErro = document.querySelector(`[data-erro-senha-de="${campo}"]`);

  entrada?.classList.remove('campo-invalido');
  entrada?.removeAttribute('aria-invalid');

  if (textoErro) {
    textoErro.textContent = '';
    textoErro.hidden = true;
  }
}
