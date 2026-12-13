/**
 * Feedback reutilizável ao usuário para qualquer seção CRUD (OCP / DRY).
 * Consulta o DOM sob demanda: importar este módulo não acessa a página.
 */

export function criarControladorMensagens(seletor) {
  let temporizador = null;

  return function exibir(texto, tipo = 'info') {
    const area = document.querySelector(seletor);

    if (!area) {
      return;
    }

    window.clearTimeout(temporizador);
    area.textContent = texto;
    area.className = `mensagem mensagem--${tipo}`;
    area.hidden = false;

    if (tipo === 'sucesso') {
      temporizador = window.setTimeout(() => {
        area.hidden = true;
      }, 5000);
    }
  };
}

export const exibirMensagem = criarControladorMensagens('#mensagem');
