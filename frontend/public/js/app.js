import { moradoresApi, unidadesApi } from './api.js';
import { criarControladorMoradores } from './controladores/moradoresController.js';
import { criarControladorUnidades } from './controladores/unidadesController.js';
import { criarNavegacaoAbas } from './navegacaoAbas.js';
import { criarSincronizadorUrl } from './paginacaoUrl.js';
import * as uiFormulario from './ui/formulario.js';
import * as uiMensagens from './ui/mensagens.js';
import * as uiPaginacao from './ui/paginacao.js';
import * as uiTabela from './ui/tabela.js';
import * as uiUnidades from './ui/unidades.js';
import { validarMorador } from './validadorMorador.js';
import { validarUnidade } from './validadorUnidade.js';

/**
 * Composition root do navegador: instancia os módulos especializados e conecta
 * a navegação por abas aos controladores de Moradores e Unidades.
 */
function iniciar() {
  const urlPaginacao = criarSincronizadorUrl();
  const navegacao = criarNavegacaoAbas();

  const unidades = criarControladorUnidades({
    api: unidadesApi,
    moradoresApi,
    ui: uiUnidades,
    validar: validarUnidade,
  });

  const moradores = criarControladorMoradores({
    api: moradoresApi,
    ui: { ...uiFormulario, ...uiTabela, ...uiPaginacao, ...uiMensagens },
    validar: validarMorador,
    urlPaginacao,
    estaAtivo: () => navegacao.secaoAtual() === 'moradores',
    aoSincronizarUrl: () => navegacao.sincronizarHash(),
    aoAlterarLista: async ({ atualizarUnidades }) => {
      await Promise.all([
        unidades.atualizarSeletorMoradores(),
        atualizarUnidades && unidades.foiCarregada() ? unidades.carregar() : Promise.resolve(),
      ]);
    },
  });

  moradores.iniciar();
  unidades.iniciar();

  navegacao.configurar((secao) => {
    if (secao === 'unidades') {
      unidades.carregarSeNecessario();
    }
  });

  const inicial = navegacao.ativar(navegacao.secaoDoHash(), { atualizarHash: false });
  moradores.carregar();

  if (inicial === 'unidades') {
    unidades.carregarSeNecessario();
  } else {
    unidades.atualizarSeletorMoradores();
  }
}

iniciar();
