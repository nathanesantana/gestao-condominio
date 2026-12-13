/**
 * Tabela de unidades habitacionais: estado de carregamento, formatação de andar
 * e renderização das linhas. Consulta o DOM sob demanda.
 */

const TOTAL_COLUNAS = 5;

function elemento(seletor) {
  return document.querySelector(seletor);
}

export function formatarAndar(andar) {
  const numero = Number(andar);

  if (Number.isNaN(numero)) {
    return String(andar ?? '');
  }

  return numero === 0 ? 'Térreo' : `${numero}º`;
}

export function exibirCarregandoUnidades() {
  const corpoTabela = elemento('#corpo-tabela-unidades');
  corpoTabela.replaceChildren();

  const linha = document.createElement('tr');
  linha.className = 'linha-carregando';
  const celula = document.createElement('td');
  celula.colSpan = TOTAL_COLUNAS;
  celula.className = 'tabela-carregando';
  celula.textContent = 'Carregando unidades...';
  linha.append(celula);
  corpoTabela.append(linha);

  elemento('#estado-vazio-unidades').hidden = true;
  elemento('#contador-unidades').textContent = '';
}

export function renderizarTabelaUnidades(unidades, acoes, total = unidades.length) {
  const corpoTabela = elemento('#corpo-tabela-unidades');
  corpoTabela.replaceChildren();

  unidades.forEach((unidade) => {
    corpoTabela.append(criarLinhaUnidade(unidade, acoes));
  });

  elemento('#estado-vazio-unidades').hidden = total > 0;
  elemento('#contador-unidades').textContent = total === 1
    ? 'Total: 1 unidade'
    : `Total: ${total} unidades`;
}

function criarLinhaUnidade(unidade, acoes) {
  const linha = document.createElement('tr');
  linha.append(
    criarCelulaUnidade(unidade.bloco, 'Bloco', 'celula-nome'),
    criarCelulaUnidade(unidade.numero_apartamento, 'Apartamento', 'celula-documento'),
    criarCelulaUnidade(formatarAndar(unidade.andar), 'Andar', 'celula-documento'),
    criarCelulaUnidade(unidade.nome_morador ?? '—', 'Responsável', 'celula-texto'),
    criarCelulaAcoesUnidade(unidade, acoes),
  );

  return linha;
}

function criarCelulaUnidade(texto, rotulo, classe = '') {
  const celula = document.createElement('td');
  celula.textContent = texto;
  celula.setAttribute('data-rotulo', rotulo);

  if (classe !== '') {
    celula.className = classe;
  }

  return celula;
}

function criarCelulaAcoesUnidade(unidade, { aoEditar, aoRemover }) {
  const celula = document.createElement('td');
  celula.className = 'celula-acoes';
  celula.setAttribute('data-rotulo', 'Ações');
  const grupo = document.createElement('div');
  grupo.className = 'grupo-acoes';

  const rotuloUnidade = `${unidade.bloco} - Apto ${unidade.numero_apartamento}`;

  const botaoEditar = document.createElement('button');
  botaoEditar.type = 'button';
  botaoEditar.className = 'botao-acao botao-acao--editar';
  botaoEditar.textContent = 'Editar';
  botaoEditar.setAttribute('aria-label', `Editar ${rotuloUnidade}`);
  botaoEditar.addEventListener('click', () => aoEditar(unidade.id));

  const botaoRemover = document.createElement('button');
  botaoRemover.type = 'button';
  botaoRemover.className = 'botao-acao botao-acao--perigo';
  botaoRemover.textContent = 'Excluir';
  botaoRemover.setAttribute('aria-label', `Excluir ${rotuloUnidade}`);
  botaoRemover.addEventListener('click', () => aoRemover(unidade));

  grupo.append(botaoEditar, botaoRemover);
  celula.append(grupo);

  return celula;
}
