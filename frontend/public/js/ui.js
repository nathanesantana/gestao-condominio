/**
 * Fachada da apresentação: ponto de import único usado por app.js,
 * delegando cada responsabilidade ao seu próprio módulo.
 *
 * - ui/navegacao.js  → menu principal, drawer mobile e troca de seções
 * - ui/formulario.js → campos, erros de validação e eventos de pessoa
 * - ui/senha.js      → formulário e feedback da tela de troca de senha
 * - ui/tabela.js     → listagem, estado de carregamento e ações
 * - ui/mensagens.js  → mensagens de feedback da tela de pessoas
 */
export * from './ui/navegacao.js';
export * from './ui/formulario.js';
export * from './ui/senha.js';
export * from './ui/tabela.js';
export * from './ui/mensagens.js';
