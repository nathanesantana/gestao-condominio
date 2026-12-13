# Problemas e Limitações do CRUD Inicial de Pessoas e Como Foram Corrigidos

Este documento reúne os problemas técnicos, limitações arquiteturais e falhas de usabilidade que existiam na versão inicial do projeto (`5df1ddc`, quando o sistema era apenas um CRUD simples de **Pessoas**) e indica como cada ponto foi corrigido ao longo da evolução para o **Sistema de Gestão de Condomínio**.

---

## 1. Interface, Layout e Responsividade (Frontend)

### 1.1. Estouro horizontal no CSS Grid (`.cartao` sem `min-width: 0`)
* **Problema:** Em `style.css`, o container `.conteudo` usava `display: grid`, mas os cards (`.cartao`) e campos (`.campo`) não definiam `min-width: 0`. Em CSS Grid, itens assumem `min-width: auto` por padrão, fazendo com que tabelas largas empurrassem o card para fora da tela e quebrassem o comportamento de `overflow-x: auto`.
* **Correção:** Adicionado `min-width: 0` em `.cartao` e `.campo`, garantindo contenção correta do layout em qualquer largura de tela (`47f6da7`, `ca8950e`).

### 1.2. Tabela inutilizável no mobile, grade espremida e alvos de toque pequenos
* **Problema:**
  * A tabela de 5 colunas forçava rolagem horizontal difícil em celulares;
  * A grade do formulário (`auto-fit, minmax(220px, 1fr)`) gerava até 4 colunas estreitas no desktop, espremendo nomes longos;
  * Campos e botões não garantiam área mínima de toque (`44px`), e campos abaixo de `16px` podiam disparar zoom automático no iOS Safari.
* **Correção:** Adotada grade *mobile-first* (1 coluna no celular e 2×2 a partir de `640px`), conversão da tabela em **cards empilhados** com rótulos via `data-rotulo` abaixo de `768px`, altura mínima de `44px` para botões/inputs e `font-size: 1rem` (`16px`) nos campos (`47f6da7`, `ca8950e`).

### 1.3. Cabeçalho desalinhado e perda do cabeçalho/formulário ao rolar a listagem
* **Problema:** O cabeçalho não seguia o alinhamento máximo do conteúdo e, conforme a lista crescia, tanto o topo quanto o formulário de cadastro sumiam da tela durante a rolagem.
* **Correção:** Criado container interno alinhado (`.topo-interno`), cabeçalho fixo no topo (`position: sticky`) e, em telas desktop (`>= 769px` e altura `>= 680px`), fixação do cabeçalho, formulário, título/cabeçalho da tabela e barra de paginação — deixando apenas as linhas da tabela com rolagem interna (`47f6da7`, `ca8950e`).

---

## 2. Desempenho, API e Paginação

### 2.1. Listagem sem paginação e ausência de leitura de query string
* **Problema:** O endpoint `GET /pessoas` retornava **todos** os registros da tabela de uma única vez (`SELECT ...` sem `LIMIT`/`OFFSET`), e `Request.php` sequer fazia leitura de parâmetros da query string. Em uma base maior, isso degradaria o tempo de resposta e a navegação na tela.
* **Correção:** Implementada leitura de query string (`Request::query()` e `Request::queryInt()`), consultas paginadas no repositório (`paginar()` e `contar()`), regra de negócio com padrão de 10 itens (máximo 100 e ajuste automático caso a página exceda o total), metadados `meta` na resposta JSON e barra de paginação com sincronização na URL (`?pagina=&por_pagina=`) no frontend (`43331c8`, `aa26b8b`, `828d41d`).

---

## 3. Banco de Dados e Persistência

### 3.1. Acoplamento exclusivo ao SQLite e incompatibilidades com MySQL
* **Problema:**
  * `Connection.php` aceitava apenas SQLite local;
  * O repositório usava sintaxes específicas de SQLite (`COLLATE NOCASE` e `strftime(...)`);
  * `bin/init-db.php` executava todo o arquivo SQL em um único `$pdo->exec()`, o que falha no MySQL PDO com `ATTR_EMULATE_PREPARES => false` ao haver múltiplas instruções;
  * No MySQL, um `UPDATE` que não altera valores retorna `rowCount() === 0` por padrão, o que gerava falso erro `404` ao salvar um registro sem modificar campos;
  * `ErrorHandler` dependia diretamente de `PDOException` e interpretava mensagens textuais do banco.
* **Correção:** Adicionado suporte completo ao **MySQL 8.4** com `PDO::MYSQL_ATTR_FOUND_ROWS => true`, abstração via `DatabaseDriver`, `DatabaseDriverFactory` e `SqlDialect` (`MysqlDialect` e `SqliteDialect`), execução instrução por instrução com retentativas em `bin/init-db.php`, e exceções semânticas de domínio (`DomainConflictException`, `CpfConflictException`, `IntegrityConflictException`) desacoplando a camada HTTP do PDO (`cd2eca9`, `828d41d`, `22398da`).

### 3.2. Ausência de integridade referencial, `PRAGMA foreign_keys` nos testes e erro bruto ao excluir vínculos
* **Problema:** O banco tinha apenas uma tabela isolada sem relacionamentos, o helper de testes em memória (`bancoEmMemoria()`) não habilitava `PRAGMA foreign_keys = ON` no SQLite, e o método `remover()` do repositório não tratava violações de chave estrangeira.
* **Correção:** Criada a tabela `unidades` com relacionamento **1:N** (`FOREIGN KEY (id_morador) REFERENCES moradores(id) ON DELETE RESTRICT`, `UNIQUE (bloco, numero_apartamento)` e `CHECK (andar >= 0)`), habilitado `PRAGMA foreign_keys = ON` nos testes e tratado o erro de chave estrangeira em `PdoMoradorRepository::remover()` convertendo-o em `IntegrityConflictException` (`409 Conflict` com mensagem amigável) (`22398da`).

---

## 4. Infraestrutura, Ambiente e Segurança

### 4.1. Falha do `entrypoint.sh` no Docker em ambiente Windows (CRLF)
* **Problema:** Sem `.gitattributes`, o Git no Windows convertia `backend/docker/entrypoint.sh` para quebras de linha `CRLF` (`\r\n`), fazendo o container Linux encerrar na inicialização com código `255`.
* **Correção:** Criado `.gitattributes` forçando `*.sh text eol=lf` e adicionada normalização `sed -i 's/\r$//'` no `backend/Dockerfile` (`9b142d1`).

### 4.2. Falta de `.env.example` e risco de versionar credenciais (`.env`)
* **Problema:** O `.gitignore` não ignorava `.env` nem `.env.local`, não havia arquivo de exemplo documentando as variáveis necessárias do banco e o `docker-compose.yml` trazia valores fixos.
* **Correção:** Criado `.env.example`, adicionados `.env` e `.env.local` ao `.gitignore` e atualizado o `docker-compose.yml` para ler as variáveis de ambiente com valores padrão de fallback (`040eee7`).

---

## 5. Arquitetura, Manutenibilidade e Testes

### 5.1. Acoplamento no frontend (`app.js`) e risco de listeners duplicados
* **Problema:** `app.js` concentrava estado, manipulação de URL, eventos e lógica de tela em um único arquivo, dificultando escalar para novos cadastros; além disso, reconfigurar controles de paginação podia registrar ouvintes duplicados no mesmo elemento.
* **Correção:** Modularização em `paginacaoUrl.js`, `navegacaoAbas.js`, `controladores/moradoresController.js`, `controladores/unidadesController.js`, `validadorMorador.js` e `validadorUnidade.js`, proteção contra listeners duplicados com `WeakSet` em `ui/paginacao.js` e extração de `CrudController` e `Presenter::paginated()` no backend (`828d41d`, `22398da`, `4c64e38`).

### 5.2. Falta de testes para renderização da tabela e domínio genérico
* **Problema:** A camada visual da tabela (`ui/tabela.js`) não tinha cobertura de testes automatizados no commit inicial, e toda a modelagem/nomenclatura era genérica (**Cadastro de Pessoas**) sem refletir o domínio real de um condomínio.
* **Correção:** Adicionadas suítes automatizadas para tabela, paginação, abas e unidades (`frontend/tests/grupos/tabela.js`, `paginacao.js`, `unidades.js`, além das suítes de unidade, contrato e HTTP de unidades no backend) e renomeação integral do projeto para **Sistema de Gestão de Condomínio** (**Moradores** e **Unidades**) (`47f6da7`, `444a899`, `22398da`, `4c64e38`).
