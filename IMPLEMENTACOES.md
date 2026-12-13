# Histórico de Implementações — Sistema de Gestão de Condomínio

Este documento descreve todas as implementações, refatorações e evoluções realizadas no projeto desde o primeiro commit até o estado atual na branch `main`.

---

## 1. Visão Geral da Evolução

O projeto nasceu como um CRUD didático de **Cadastro de Pessoas** utilizando PHP 8.3, SQLite, HTML, CSS, JavaScript (ES Modules) e Docker — sem frameworks ou dependências de runtime. Ao longo do desenvolvimento, evoluiu para um **Sistema de Gestão de Condomínio** completo com:

* Dois CRUDs integrados com relacionamento **1:N** no banco de dados: **Moradores** e **Unidades Habitacionais**;
* Persistência em **MySQL 8.4** via Docker (mantendo **SQLite em memória** para testes rápidos sem rede);
* **Paginação** completa no backend e no frontend com sincronização de URL;
* **Refatoração arquitetural voltada aos princípios SOLID** (drivers/dialetos SQL plugáveis, `CrudController`, `DomainConflictException`, controladores e validadores separados no frontend);
* **Identidade visual própria** (paleta laranja/terracota e creme, imagem de fundo, cabeçalho e formulário fixos no desktop, rolagem isolada na tabela e layout responsivo em cards no mobile);
* **Três suítes de testes automatizados** cobrindo unidade, contrato de repositórios (SQLite e memória), integração HTTP contra MySQL e módulos do frontend.

---

## 2. Linha do Tempo por Commit

### 1. `5df1ddc` (2026-11-22) — `primeiro commit`
* Estrutura base do projeto com frontend (`httpd:2.4-alpine` + HTML/CSS/JS ESM) e backend (`php:8.3-apache` + SQLite via PDO) em containers Docker separados.
* CRUD inicial de **Pessoas** (`nome`, `cpf`, `rg`, `nome_genitora`) com validação nos dois lados, máscara de CPF preservando a posição do cursor, tratamento de erros padronizado em JSON, CORS configurável e autoload PSR-4 próprio.
* Suítes iniciais de testes de unidade/contrato (`backend/tests/unidade.php`), HTTP (`backend/tests/rodar.php`), frontend (`frontend/tests/rodar.js`), script `scripts/smoke-test.sh` e material didático na pasta `livro/`.

### 2. `47f6da7` (2026-11-23) — `aplicado responsividade na aplicação e inserido menu de navegação`
* Implementação de responsividade completa no frontend:
  * Grade de formulário *mobile-first* (1 coluna no celular, 2×2 a partir de `640px`), campos/botões com altura mínima de `44px` para toque e botões em largura total abaixo de `600px`;
  * Transformação da tabela em **cards empilhados** no mobile (`<= 768px`) usando `data-rotulo` em cada célula, preservando a semântica e a acessibilidade (`thead` oculto apenas visualmente);
  * Adição de testes unitários para a renderização responsiva da tabela (`frontend/tests/grupos/tabela.js`).
* Estrutura inicial de menu de navegação responsivo (incluindo tela de troca de senha e botão de saída, posteriormente removidos ao cancelar a etapa de login).

### 3. `43331c8` (2026-12-11) — `feat(backend): implementa paginação na listagem de pessoas`
* Suporte a parâmetros de query string em `Request` (`pagina` e `por_pagina`).
* Criação do objeto de valor `PaginaDePessoas` e dos métodos `paginar(limite, deslocamento)` e `contar()` no contrato do repositório (`PdoPessoaRepository` e dublê em memória).
* Regra `listarPaginado()` no serviço com padrão de 10 itens por página, limite máximo de 100 e ajuste automático caso a página solicitada ultrapasse o total disponível.
* Resposta JSON enriquecida com metadados (`total`, `pagina`, `por_pagina`, `total_paginas`, `tem_anterior`, `tem_proxima`) e novos testes de unidade, contrato e HTTP.

### 4. `cd2eca9` (2026-12-11) — `feat(database): adiciona suporte e serviço MySQL 8.4 no Docker`
* Adição do serviço **MySQL 8.4** (`mysql-data` persistente e `healthcheck`) no `docker-compose.yml`.
* Instalação da extensão `pdo_mysql` no `backend/Dockerfile` e criação do esquema `backend/database/schema.mysql.sql` (`InnoDB`, `utf8mb4_unicode_ci`, chave única de CPF e índice por nome).
* Suporte a variáveis `DB_DRIVER`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` e `DB_PASS`, conexão PDO com `PDO::MYSQL_ATTR_FOUND_ROWS => true` e inicialização resiliente com tentativas no `bin/init-db.php`.
* Teste unitário cobrindo erro `1062 Duplicate entry` do MySQL.

### 5. `90b84e1` (2026-12-11) — `refactor(frontend): remove menu de navegação e tela de troca de senha`
* Remoção da casca temporária ligada ao login cancelado (`ui/navegacao.js`, `ui/senha.js`, `validarTrocaSenha`, botões de menu/sair e testes correspondentes), mantendo toda a responsividade intacta.

### 6. `aa26b8b` (2026-12-11) — `feat(frontend): adiciona paginação na listagem de pessoas`
* Atualização do cliente HTTP (`api.js`) para enviar `?pagina=&por_pagina=` e retornar `{ data, meta }`.
* Criação do módulo `ui/paginacao.js` com faixa exibida (`Mostrando X–Y de Z`), seletor de itens por página (`5`, `10`, `20`, `50`), botões **Anterior** / **Próxima** e páginas numeradas com reticências (`…`).
* Sincronização da paginação com a URL (`?pagina=&por_pagina=`), layout responsivo dos controles no mobile e criação da suíte `frontend/tests/grupos/paginacao.js`.

### 7. `828d41d` (2026-12-11) — `refactor: reforça aderência aos princípios SOLID no backend e frontend`
* **Backend:**
  * Introdução de `DatabaseDriver`, `MysqlDriver`, `SqliteDriver`, `DatabaseDriverFactory` e `SqlDialect` (`MysqlDialect` / `SqliteDialect`), unificando o acesso PDO em um único repositório parametrizado por dialeto (OCP/DIP);
  * Introdução de exceções semânticas de persistência (`CpfConflictException` e `IntegrityConflictException`) desacoplando `ErrorHandler` do `PDOException`;
  * Centralização da serialização paginada no `Presenter` e leitura tipada `Request::queryInt()`.
* **Frontend:**
  * Extração da sincronização de paginação com URL para `paginacaoUrl.js` com `location`/`history` injetáveis (SRP/DIP).

### 8. `444a899` (2026-12-11) — `refactor: renomeia projeto para Sistema de Gestão de Condomínio (Moradores)`
* Renomeação completa do domínio de **Pessoas** para **Moradores** e do projeto para **Sistema de Gestão de Condomínio**:
  * Docker e banco: `gestao-condominio`, containers `gestao-condominio-*`, banco `gestao_condominio`, tabela `moradores` (`uk_moradores_cpf`, `idx_moradores_nome`);
  * Backend: `Morador`, `PaginaDeMoradores`, `MoradorValidator`, `MoradorValidatorInterface`, `MoradorPresenter`, `MoradorRepository`, `PdoMoradorRepository`, `MoradorService`, `MoradorController` e endpoints `/moradores`;
  * Frontend, `scripts/smoke-test.sh`, `README.md` e todas as suítes de testes atualizadas para o novo domínio.

### 9. `040eee7` (2026-12-12) — `chore: adiciona .env.example com variáveis do banco e ignora .env`
* Criação do `.env.example` documentando as variáveis do MySQL, SQLite (opcional) e CORS.
* Inclusão de `.env` e `.env.local` no `.gitignore` e atualização do `docker-compose.yml` para respeitar todas as variáveis do `.env` com valores padrão de fallback.

### 10. `9b142d1` (2026-12-12) — `fix(docker): garante fim de linha LF em scripts shell no Windows`
* Adição de `.gitattributes` (`*.sh text eol=lf`) e normalização de fim de linha (`sed -i 's/\r$//'`) no `backend/Dockerfile`, prevenindo falhas de execução do `entrypoint.sh` ao trocar de branch no Windows.

### 11. `ca8950e` (2026-12-12) — `refactor(frontend): aplica novo layout, paleta laranja e cabeçalho/formulário fixos`
* Nova identidade visual baseada na paleta definida:
  * Laranja escuro (`#A94316`), Laranja principal (`#C45B25`), Laranja suave (`#E9A477`), Fundo (`#F7F3EF`) e Texto (`#292522`).
* Inclusão da imagem de fundo (`frontend/public/img/background.jpg`), cabeçalho em gradiente com ondas decorativas em SVG e ícone do condomínio.
* Refatoração dos cards (**Novo Morador** e **Moradores cadastrados**), rótulo **Nome da mãe**, contador no formato `Total: X moradores`, cabeçalho de tabela em pêssego suave (`#FBF0E6`) e botões de ação em formato pílula com ícones (**Editar** e **Excluir**).
* No desktop (`>= 769px` e altura `>= 680px`), cabeçalho, formulário, título da listagem, cabeçalho da tabela e barra de paginação permanecem **fixos**, deixando apenas as linhas da tabela com rolagem interna; no mobile e janelas baixas, o layout se adapta com rolagem natural e cards empilhados.

### 12. `22398da` (2026-12-12) — `feat(backend): implementa CRUD de unidades habitacionais (1:N com moradores)`
* Criação da tabela `unidades` em `schema.mysql.sql` e `schema.sql` com relacionamento **1:N** (`FOREIGN KEY (id_morador) REFERENCES moradores (id) ON DELETE RESTRICT ON UPDATE CASCADE`), restrição `UNIQUE (bloco, numero_apartamento)` e `CHECK (andar >= 0)`.
* Implementação completa das camadas de **Unidades**: `Unidade`, `PaginaDeUnidades`, `UnidadeValidator`, `UnidadeValidatorInterface`, `UnidadeRepository`, `PdoUnidadeRepository` (com `INNER JOIN moradores`), `UnidadeService`, `UnidadePresenter`, `UnidadeController`, `CrudController` e `DomainConflictException` / `UnidadeConflictException`.
* Validações de negócio: bloqueio de combinação duplicada `bloco + apartamento`, bloqueio de vínculo com morador inexistente, bloqueio de andar negativo e retorno `409` amigável ao tentar excluir um morador vinculado a alguma unidade.
* Rotas REST `/unidades` e `/unidades/{id:int}` + testes de unidade, contrato (SQLite e memória) e integração HTTP contra MySQL.

### 13. `4c64e38` (2026-12-12) — `feat(frontend): adiciona CRUD de unidades habitacionais e navegação por abas`
* Inclusão da aba **Unidades** mantendo o mesmo layout visual, responsividade e paginação da aba **Moradores**.
* Formulário **Nova unidade habitacional** (`Bloco`, `Número do apartamento`, `Andar`, `<select>` de `Morador responsável` sincronizado dinamicamente com os moradores cadastrados) e tabela **Unidades cadastradas** (`Bloco`, `Apartamento`, `Andar` formatado como `Térreo`/`1º`/`2º`, `Responsável`, `Ações`).
* Modularização do frontend seguindo SOLID: `navegacaoAbas.js`, `controladores/moradoresController.js`, `controladores/unidadesController.js`, `validadorMorador.js`, `validadorUnidade.js`, `ui/unidades.js`, `ui/unidadesFormulario.js`, `ui/unidadesTabela.js` e controlador de paginação reutilizável (`criarControladorPaginacao`), além de novos testes em `frontend/tests/grupos/unidades.js`.

### 14. `5a27abb` (2026-12-12) — `style(frontend): remove ícone de início e refina menu de abas Moradores/Unidades`
* Remoção do botão de ícone de casa redundante no cabeçalho.
* Refinamento do menu segmentado com efeito translúcido (`backdrop-filter: blur(8px)`) e ícones vetoriais minimalistas ao lado de **Moradores** e **Unidades**, com destaque branco/terracota na aba ativa e grade de 2 colunas no mobile.

---

## 3. Resumo do Estado Atual do Sistema

### Modelo de Dados (MySQL 8.4 / SQLite)
* **`moradores`** (`id` PK, `nome`, `cpf` UNIQUE, `rg`, `nome_genitora`, `criado_em`, `atualizado_em`)
* **`unidades`** (`id` PK, `bloco`, `numero_apartamento`, `andar` CHECK `>= 0`, `id_morador` FK → `moradores.id` `ON DELETE RESTRICT`, `criado_em`, `atualizado_em`, UNIQUE `(bloco, numero_apartamento)`)
* **Relacionamento:** 1 morador pode ser responsável por várias unidades (`1 : N`); cada unidade possui exatamente 1 morador responsável.

### Endpoints da API (`http://localhost:8081`)
* `GET /health`
* `GET /moradores?pagina=1&por_pagina=10`, `GET /moradores/{id}`, `POST /moradores`, `PUT /moradores/{id}`, `DELETE /moradores/{id}`
* `GET /unidades?pagina=1&por_pagina=10`, `GET /unidades/{id}`, `POST /unidades`, `PUT /unidades/{id}`, `DELETE /unidades/{id}`

### Suítes de Testes Automatizados
* **Backend — Unidade e Contrato (`unidade.php`):** 11 grupos, 189 casos (SQLite em memória + dublês em memória para Moradores e Unidades).
* **Backend — Integração HTTP (`rodar.php`):** 18 testes, 78 casos contra o backend + MySQL 8.4 em execução (CRUD, paginação, relacionamento 1:N, conflitos `409`/`422`, CORS e protocolo).
* **Frontend (`frontend/tests/rodar.js`):** 7 grupos, 128 casos em Node puro (CPF, validações de morador e unidade, cliente HTTP, formulário, tabela responsiva, paginação, abas e unidades).
