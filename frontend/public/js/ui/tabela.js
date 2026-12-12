import { formatarCpf } from '../cpf.js';

/**
 * Tabela de cadastros: estado de carregamento e renderização das linhas.
 * Consulta o DOM sob demanda (sem efeito colateral no import).
 */

const TOTAL_COLUNAS = 5;

function elemento(seletor) {
  return document.querySelector(seletor);
}

export function exibirCarregando() {
  const corpoTabela = elemento('#corpo-tabela');
  corpoTabela.replaceChildren();

  const linha = document.createElement('tr');
  linha.className = 'linha-carregando';
  const celula = document.createElement('td');
  celula.colSpan = TOTAL_COLUNAS;
  celula.className = 'tabela-carregando';
  celula.textContent = 'Carregando cadastros...';
  linha.append(celula);
  corpoTabela.append(linha);

  elemento('#estado-vazio').hidden = true;
  elemento('#contador').textContent = '';
}

export function renderizarTabela(moradores, acoes, total = moradores.length) {
  const corpoTabela = elemento('#corpo-tabela');
  corpoTabela.replaceChildren();

  moradores.forEach((morador) => {
    corpoTabela.append(criarLinha(morador, acoes));
  });

  elemento('#estado-vazio').hidden = total > 0;
  elemento('#contador').textContent = total === 1
    ? 'Total: 1 morador'
    : `Total: ${total} moradores`;
}

function criarLinha(morador, acoes) {
  const linha = document.createElement('tr');
  linha.append(
    criarCelula(morador.nome, 'Nome', 'celula-nome'),
    criarCelula(formatarCpf(morador.cpf), 'CPF', 'celula-documento'),
    criarCelula(morador.rg, 'RG', 'celula-documento'),
    criarCelula(morador.nome_genitora, 'Nome da mãe', 'celula-texto'),
    criarCelulaAcoes(morador, acoes),
  );

  return linha;
}

function criarCelula(texto, rotulo, classe = '') {
  const celula = document.createElement('td');
  celula.textContent = texto;
  celula.setAttribute('data-rotulo', rotulo);

  if (classe !== '') {
    celula.className = classe;
  }

  return celula;
}

function criarCelulaAcoes(morador, { aoEditar, aoRemover }) {
  const celula = document.createElement('td');
  celula.className = 'celula-acoes';
  celula.setAttribute('data-rotulo', 'Ações');
  const grupo = document.createElement('div');
  grupo.className = 'grupo-acoes';

  const botaoEditar = document.createElement('button');
  botaoEditar.type = 'button';
  botaoEditar.className = 'botao-acao botao-acao--editar';
  botaoEditar.textContent = 'Editar';
  botaoEditar.setAttribute('aria-label', `Editar ${morador.nome}`);
  botaoEditar.addEventListener('click', () => aoEditar(morador.id));

  const botaoRemover = document.createElement('button');
  botaoRemover.type = 'button';
  botaoRemover.className = 'botao-acao botao-acao--perigo';
  botaoRemover.textContent = 'Excluir';
  botaoRemover.setAttribute('aria-label', `Excluir ${morador.nome}`);
  botaoRemover.addEventListener('click', () => aoRemover(morador));

  grupo.append(botaoEditar, botaoRemover);
  celula.append(grupo);

  return celula;
}
