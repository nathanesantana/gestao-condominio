const BLOCO_MAXIMO = 20;
const APARTAMENTO_MAXIMO = 10;
const ANDAR_MAXIMO = 200;
const PADRAO_BLOCO = /^[\p{L}\p{N} .\-]+$/u;
const PADRAO_APARTAMENTO = /^[A-Za-z0-9\-/]+$/;

function normalizar(valor) {
  return String(valor ?? '').trim().replace(/\s+/g, ' ');
}

function validarBloco(valor) {
  if (valor === '') {
    return 'O bloco é obrigatório.';
  }

  if (valor.length > BLOCO_MAXIMO) {
    return `O bloco deve ter no máximo ${BLOCO_MAXIMO} caracteres.`;
  }

  if (!PADRAO_BLOCO.test(valor)) {
    return 'O bloco contém caracteres inválidos.';
  }

  return null;
}

function validarApartamento(valor) {
  if (valor === '') {
    return 'O número do apartamento é obrigatório.';
  }

  if (valor.length > APARTAMENTO_MAXIMO) {
    return `O número do apartamento deve ter no máximo ${APARTAMENTO_MAXIMO} caracteres.`;
  }

  if (!PADRAO_APARTAMENTO.test(valor)) {
    return 'O número do apartamento contém caracteres inválidos.';
  }

  return null;
}

function validarAndar(valor) {
  if (valor === '') {
    return 'O andar é obrigatório.';
  }

  if (!/^\d+$/.test(valor)) {
    return 'O andar deve ser um número inteiro não negativo.';
  }

  if (Number(valor) > ANDAR_MAXIMO) {
    return `O andar deve ser no máximo ${ANDAR_MAXIMO}.`;
  }

  return null;
}

function validarIdMorador(valor) {
  if (valor === '') {
    return 'Selecione um morador responsável.';
  }

  if (!/^\d+$/.test(valor) || Number(valor) <= 0) {
    return 'O morador responsável informado é inválido.';
  }

  return null;
}

/**
 * Valida o formulário de unidade habitacional no navegador.
 * Mesmas regras e mensagens da API (UnidadeValidator.php).
 */
export function validarUnidade(dados) {
  const erros = {};
  const validacoes = {
    bloco: validarBloco(normalizar(dados.bloco)),
    numero_apartamento: validarApartamento(normalizar(dados.numero_apartamento)),
    andar: validarAndar(String(dados.andar ?? '').trim()),
    id_morador: validarIdMorador(String(dados.id_morador ?? '').trim()),
  };

  Object.entries(validacoes).forEach(([campo, mensagem]) => {
    if (mensagem !== null) {
      erros[campo] = mensagem;
    }
  });

  return erros;
}
