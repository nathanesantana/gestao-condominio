import { criarControladorMensagens } from './mensagens.js';
import { criarControladorPaginacao } from './paginacao.js';

/**
 * Fachada de apresentação das unidades habitacionais (SRP).
 * Reexporta formulário e tabela especializados e instancia apenas os
 * controladores reutilizáveis de mensagens e paginação.
 */
export * from './unidadesFormulario.js';
export * from './unidadesTabela.js';

export const exibirMensagemUnidade = criarControladorMensagens('#mensagem-unidades');

const paginacaoUnidades = criarControladorPaginacao({
  barra: '#paginacao-unidades',
  resumo: '#resumo-paginacao-unidades',
  seletorLimite: '#por-pagina-unidades',
  botaoAnterior: '#botao-pagina-anterior-unidades',
  botaoProxima: '#botao-pagina-proxima-unidades',
  listaPaginas: '#lista-paginas-unidades',
});

export function configurarPaginacaoUnidades(opcoes) {
  paginacaoUnidades.configurar(opcoes);
}

export function ocultarPaginacaoUnidades() {
  paginacaoUnidades.ocultar();
}

export function renderizarPaginacaoUnidades(meta, quantidadeNaPagina) {
  paginacaoUnidades.renderizar(meta, quantidadeNaPagina);
}
