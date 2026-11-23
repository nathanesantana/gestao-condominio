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

export function renderizarTabela(pessoas, acoes) {
  const corpoTabela = elemento('#corpo-tabela');
  corpoTabela.replaceChildren();

  pessoas.forEach((pessoa) => {
    corpoTabela.append(criarLinha(pessoa, acoes));
  });

  elemento('#estado-vazio').hidden = pessoas.length > 0;
  elemento('#contador').textContent = pessoas.length === 1
    ? '1 pessoa cadastrada.'
    : `${pessoas.length} pessoas cadastradas.`;
}

function criarLinha(pessoa, acoes) {
  const linha = document.createElement('tr');
  linha.append(
    criarCelula(pessoa.nome, 'Nome', 'celula-nome'),
    criarCelula(formatarCpf(pessoa.cpf), 'CPF', 'celula-documento'),
    criarCelula(pessoa.rg, 'RG', 'celula-documento'),
    criarCelula(pessoa.nome_genitora, 'Nome da genitora', 'celula-texto'),
    criarCelulaAcoes(pessoa, acoes),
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

function criarCelulaAcoes(pessoa, { aoEditar, aoRemover }) {
  const celula = document.createElement('td');
  celula.className = 'celula-acoes';
  celula.setAttribute('data-rotulo', 'Ações');
  const grupo = document.createElement('div');
  grupo.className = 'grupo-acoes';

  const botaoEditar = document.createElement('button');
  botaoEditar.type = 'button';
  botaoEditar.className = 'botao-acao';
  botaoEditar.textContent = 'Editar';
  botaoEditar.setAttribute('aria-label', `Editar ${pessoa.nome}`);
  botaoEditar.addEventListener('click', () => aoEditar(pessoa.id));

  const botaoRemover = document.createElement('button');
  botaoRemover.type = 'button';
  botaoRemover.className = 'botao-acao botao-acao--perigo';
  botaoRemover.textContent = 'Excluir';
  botaoRemover.setAttribute('aria-label', `Excluir ${pessoa.nome}`);
  botaoRemover.addEventListener('click', () => aoRemover(pessoa));

  grupo.append(botaoEditar, botaoRemover);
  celula.append(grupo);

  return celula;
}
