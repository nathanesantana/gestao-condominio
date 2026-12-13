/**
 * Formulário de cadastro/edição de unidades habitacionais: leitura dos campos,
 * seletor de morador responsável, erros por campo e eventos de digitação.
 * Consulta o DOM sob demanda (sem efeito colateral no import).
 */

function elemento(seletor) {
  return document.querySelector(seletor);
}

function camposUnidade() {
  return {
    bloco: elemento('#unidade-bloco'),
    numero_apartamento: elemento('#unidade-apartamento'),
    andar: elemento('#unidade-andar'),
    id_morador: elemento('#unidade-morador'),
  };
}

function definirTextoBotaoSalvarUnidade(texto) {
  const destino = elemento('#botao-salvar-unidade-texto') ?? elemento('#botao-salvar-unidade');
  destino.textContent = texto;
}

export function preencherOpcoesMoradores(moradores) {
  const select = elemento('#unidade-morador');

  if (!select) {
    return;
  }

  const selecionadoAntes = select.value;
  select.replaceChildren();

  const padrao = document.createElement('option');
  padrao.value = '';
  padrao.textContent = moradores.length === 0
    ? 'Cadastre um morador primeiro'
    : 'Selecione um morador';
  select.append(padrao);

  moradores.forEach((morador) => {
    const opcao = document.createElement('option');
    opcao.value = String(morador.id);
    opcao.textContent = morador.nome;
    select.append(opcao);
  });

  if (moradores.some((morador) => String(morador.id) === selecionadoAntes)) {
    select.value = selecionadoAntes;
  } else {
    select.value = '';
  }
}

export function obterDadosUnidade() {
  const entradas = camposUnidade();

  return {
    bloco: entradas.bloco.value,
    numero_apartamento: entradas.numero_apartamento.value,
    andar: entradas.andar.value,
    id_morador: entradas.id_morador.value,
  };
}

export function obterIdUnidadeEmEdicao() {
  const valor = elemento('#unidade-id').value;

  return valor === '' ? null : Number(valor);
}

export function limparFormularioUnidade() {
  elemento('#form-unidade').reset();
  elemento('#unidade-id').value = '';
  limparErrosUnidade();
  elemento('#titulo-formulario-unidade').textContent = 'Nova unidade habitacional';
  definirTextoBotaoSalvarUnidade('Cadastrar unidade');
  elemento('#botao-salvar-unidade').classList.remove('botao-primario--edicao');
  elemento('#botao-cancelar-unidade').hidden = true;
}

export function iniciarEdicaoUnidade(unidade) {
  const entradas = camposUnidade();

  elemento('#unidade-id').value = String(unidade.id);
  entradas.bloco.value = unidade.bloco;
  entradas.numero_apartamento.value = unidade.numero_apartamento;
  entradas.andar.value = String(unidade.andar);
  entradas.id_morador.value = String(unidade.id_morador);
  limparErrosUnidade();

  elemento('#titulo-formulario-unidade').textContent = `Editar unidade #${unidade.id}`;
  definirTextoBotaoSalvarUnidade('Salvar alterações');
  elemento('#botao-salvar-unidade').classList.add('botao-primario--edicao');
  elemento('#botao-cancelar-unidade').hidden = false;

  elemento('#form-unidade').scrollIntoView({ behavior: 'smooth', block: 'start' });
  entradas.bloco.focus({ preventScroll: true });
}

export function mostrarErrosUnidade(erros) {
  const entradas = camposUnidade();
  limparErrosUnidade();
  let primeiroCampo = null;

  Object.entries(erros).forEach(([campo, mensagem]) => {
    const entrada = entradas[campo];
    const textoErro = document.querySelector(`[data-erro-unidade-de="${campo}"]`);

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

export function limparErrosUnidade() {
  Object.values(camposUnidade()).forEach((entrada) => {
    entrada?.classList.remove('campo-invalido');
    entrada?.removeAttribute('aria-invalid');
  });

  document.querySelectorAll('[data-erro-unidade-de]').forEach((textoErro) => {
    textoErro.textContent = '';
    textoErro.hidden = true;
  });
}

export function definirEnvioUnidadeEmAndamento(emAndamento) {
  const botao = elemento('#botao-salvar-unidade');

  botao.disabled = emAndamento;
  botao.setAttribute('aria-busy', String(emAndamento));
}

export function aoSubmeterUnidade(handler) {
  elemento('#form-unidade').addEventListener('submit', handler);
}

export function aoCancelarEdicaoUnidade(handler) {
  elemento('#botao-cancelar-unidade').addEventListener('click', handler);
}

export function configurarEventosDeUnidade() {
  const entradas = camposUnidade();

  Object.entries(entradas).forEach(([campo, entrada]) => {
    const evento = campo === 'id_morador' ? 'change' : 'input';
    entrada?.addEventListener(evento, () => limparErroCampoUnidade(campo));
  });
}

function limparErroCampoUnidade(campo) {
  const entrada = camposUnidade()[campo];
  const textoErro = document.querySelector(`[data-erro-unidade-de="${campo}"]`);

  entrada?.classList.remove('campo-invalido');
  entrada?.removeAttribute('aria-invalid');

  if (textoErro) {
    textoErro.textContent = '';
    textoErro.hidden = true;
  }
}
