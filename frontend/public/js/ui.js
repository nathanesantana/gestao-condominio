/**
 * Fachada da apresentação: ponto de import único usado por app.js,
 * delegando cada responsabilidade ao seu próprio módulo.
 *
 * - ui/formulario.js → campos, erros de validação e eventos de morador
 * - ui/tabela.js     → listagem, estado de carregamento e ações de moradores
 * - ui/paginacao.js  → controles de página e tamanho de página
 * - ui/mensagens.js  → mensagens de feedback da tela de moradores
 * - ui/unidades.js   → formulário, listagem, paginação e mensagens de unidades
 */
export * from './ui/formulario.js';
export * from './ui/tabela.js';
export * from './ui/paginacao.js';
export * from './ui/mensagens.js';
export * from './ui/unidades.js';
