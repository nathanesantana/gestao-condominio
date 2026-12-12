# Sistema de Gestão de Condomínio — Cadastro de Moradores

Aplicação web de **Gestão de Condomínio** com cadastro principal de **Moradores** (`nome`, `cpf`, `rg`, `nome_genitora`), paginação e interface responsiva.

O projeto mantém uma arquitetura **sem frameworks** (nada de Laravel, Symfony, React, Vue, jQuery, Bootstrap, Composer ou npm em runtime): apenas Apache, PHP 8.3, MySQL 8.4 (com suporte a SQLite em memória para testes), JavaScript (ESM), HTML, CSS e Docker.

---

## 1. Stack e portas

| Camada        | Tecnologia                                 | Endereço                 |
| ------------- | ------------------------------------------ | ------------------------ |
| Frontend      | Apache `httpd:2.4-alpine` + HTML/CSS/JS    | http://localhost:8080    |
| Backend (API) | Apache + PHP 8.3 (imagem `php:8.3-apache`) | http://localhost:8081    |
| Banco         | MySQL 8.4 via PDO (volume `mysql-data`)    | `127.0.0.1:3306`         |

```
┌──────────────────────────┐        HTTP + JSON        ┌──────────────────────────┐
│  Navegador               │  fetch() + CORS           │  API PHP                 │
│  http://localhost:8080   │ ───────────────────────►  │  http://localhost:8081   │
│  HTML + CSS + JS (ESM)   │ ◄───────────────────────  │  Router → Controller →   │
└──────────────────────────┘        JSON / erros       │  Service → Repository    │
                                                       │  → PDO → MySQL 8.4       │
                                                       └──────────────────────────┘
```

Os containers são independentes: o frontend **não** executa PHP e a API **não** devolve HTML.
O único contrato entre eles é a API JSON documentada abaixo.

---

## 2. Como executar

Pré-requisitos: Docker e Docker Compose.

```bash
# na raiz do projeto
docker compose up -d --build
```

Aguarde `mysql` e `backend` ficarem `healthy` e acesse <http://localhost:8080>.

Para parar:

```bash
docker compose down          # mantém o banco (volume mysql-data)
docker compose down -v       # apaga também o banco
```

Para ver logs:

```bash
docker compose logs -f backend
docker compose logs -f frontend
docker compose logs -f mysql
```

---

## 3. Estrutura do projeto

```
.
├── docker-compose.yml          # mysql, backend, frontend + perfis de teste
├── backend/
│   ├── Dockerfile              # php:8.3-apache + pdo_mysql + mod_rewrite
│   ├── bin/init-db.php         # inicializa o esquema usando o DatabaseDriver ativo
│   ├── database/
│   │   ├── schema.mysql.sql    # DDL MySQL 8+ (tabela moradores)
│   │   └── schema.sql          # DDL SQLite (usado nos testes de contrato em memória)
│   ├── docker/
│   │   ├── apache-vhost.conf   # DocumentRoot -> public/
│   │   ├── php.ini
│   │   └── entrypoint.sh       # inicializa o banco e sobe o Apache
│   ├── public/
│   │   ├── index.php           # front controller (único arquivo acessível)
│   │   └── .htaccess           # encaminha tudo para index.php
│   ├── tests/                  # suítes sem PHPUnit, assertivas próprias
│   │   ├── unidade.php         # unidade + contrato (SQLite em memória e dublê)
│   │   ├── rodar.php           # suíte HTTP contra o container
│   │   ├── contrato.php        # contrato de MoradorRepository, rodado 2×
│   │   ├── repositorioEmMemoria.php # dublê em memória
│   │   ├── assertivas.php      # micro-runner
│   │   ├── http.php            # cliente HTTP mínimo
│   │   ├── apoioHttp.php       # pedido à API, CPF novo, morador descartável
│   │   ├── grupos/             # cpf, validação, resultado, rotas, serviço, erros
│   │   └── casos/              # HTTP: crud, paginação e protocolo (CORS, 405, JSON)
│   └── src/
│       ├── autoload.php        # autoload PSR-4 sem Composer
│       ├── Bootstrap.php       # composition root
│       ├── Routes.php          # tabela de rotas da API
│       ├── Config/             # variáveis de ambiente
│       ├── Database/           # Connection, drivers (MySQL/SQLite), dialetos e fábrica
│       ├── Domain/             # Morador, PaginaDeMoradores, Cpf, ValidationResult, validador
│       ├── Repository/         # interface MoradorRepository + PdoMoradorRepository
│       ├── Service/            # regras de negócio (validação, CPF único, paginação)
│       ├── Controller/         # MoradorController (HTTP <-> serviço)
│       ├── Http/               # Request, Response, Router, Cors, ErrorHandler, MoradorPresenter
│       └── Exception/          # erros de domínio e HTTP
├── frontend/
│   ├── Dockerfile              # httpd:2.4-alpine
│   ├── package.json            # metadados + script de teste (sem dependências)
│   ├── tests/                  # suíte do navegador em Node puro
│   │   ├── rodar.js            # runner
│   │   ├── assertivas.js       # micro-runner
│   │   └── grupos/             # cpf, validação, api, formulário, tabela, paginação
│   └── public/
│       ├── index.html
│       ├── css/style.css       # layout responsivo (tabela -> cards no mobile)
│       └── js/
│           ├── config.js       # endereço da API
│           ├── api.js          # cliente HTTP (fetch injetável)
│           ├── cpf.js          # máscara e validação de CPF
│           ├── validador.js    # validação dos campos no navegador
│           ├── paginacaoUrl.js # sincronização de paginação com a URL
│           ├── ui.js           # fachada da apresentação
│           ├── ui/
│           │   ├── formulario.js  # campos, erros e eventos
│           │   ├── tabela.js      # listagem, carregamento e ações
│           │   ├── paginacao.js   # controles de página e tamanho de página
│           │   └── mensagens.js   # feedback ao usuário
│           └── app.js          # orquestração dos eventos
└── scripts/smoke-test.sh       # teste de fumaça do CRUD com curl
```

---

## 4. API

Base: `http://localhost:8081`

| Método   | Rota              | Descrição                      | Sucesso |
| -------- | ----------------- | ------------------------------ | ------- |
| `GET`    | `/health`         | Verificação de saúde           | `200`   |
| `GET`    | `/moradores`      | Lista moradores (com paginação)| `200`   |
| `GET`    | `/moradores/{id}` | Busca um morador               | `200`   |
| `POST`   | `/moradores`      | Cadastra morador               | `201`   |
| `PUT`    | `/moradores/{id}` | Atualiza morador               | `200`   |
| `DELETE` | `/moradores/{id}` | Remove morador                 | `204`   |

### Paginação (`GET /moradores`)

Parâmetros de query aceitos:
- `pagina`: número da página (padrão `1`; valores acima do total são ajustados para a última página).
- `por_pagina`: itens por página (padrão `10`, máximo `100`).

```json
{
  "data": [
    {
      "id": 1,
      "nome": "Maria da Silva",
      "cpf": "52998224725",
      "rg": "12.345.678-9",
      "nome_genitora": "Ana da Silva"
    }
  ],
  "meta": {
    "total": 15,
    "pagina": 1,
    "por_pagina": 10,
    "total_paginas": 2,
    "tem_anterior": false,
    "tem_proxima": true
  }
}
```

### Corpo de entrada (POST/PUT)

```json
{
  "nome": "Maria da Silva",
  "cpf": "529.982.247-25",
  "rg": "12.345.678-9",
  "nome_genitora": "Ana da Silva"
}
```

O CPF pode ser enviado com ou sem máscara: a API guarda apenas os 11 dígitos. O `POST` devolve também o cabeçalho `Location: /moradores/{id}`.

### Resposta de erro

```json
{
  "error": {
    "code": "validation_error",
    "message": "Existem campos inválidos na requisição.",
    "fields": {
      "cpf": "O CPF informado é inválido."
    }
  }
}
```

Códigos: `validation_error` (422), `not_found` (404), `route_not_found` (404), `method_not_allowed` (405), `invalid_json` (400), `unsupported_media_type` (415), `cpf_conflict` (409), `integrity_conflict` (409) e `internal_error` (500).

### Exemplos com curl

```bash
curl "http://localhost:8081/moradores?pagina=1&por_pagina=10"

curl -X POST http://localhost:8081/moradores \
  -H 'Content-Type: application/json' \
  -d '{"nome":"Maria da Silva","cpf":"529.982.247-25","rg":"12.345.678-9","nome_genitora":"Ana da Silva"}'

curl -X PUT http://localhost:8081/moradores/1 \
  -H 'Content-Type: application/json' \
  -d '{"nome":"Maria Santos","cpf":"529.982.247-25","rg":"12.345.678-9","nome_genitora":"Ana da Silva"}'

curl -X DELETE http://localhost:8081/moradores/1
```

---

## 5. Banco de dados

Por padrão, o `docker-compose.yml` sobe **MySQL 8.4** com volume persistente `mysql-data` (`gestao_condominio` / `condominio_user` / `condominio_pass`).

```sql
CREATE TABLE IF NOT EXISTS moradores (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome           VARCHAR(120) NOT NULL,
    cpf            CHAR(11) NOT NULL,
    rg             VARCHAR(20) NOT NULL,
    nome_genitora  VARCHAR(120) NOT NULL,
    criado_em      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_moradores_cpf (cpf),
    KEY idx_moradores_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

O acesso é feito com **PDO e prepared statements** via `PdoMoradorRepository` + `SqlDialect` (`MysqlDialect` / `SqliteDialect`) e `DatabaseDriverFactory`.

---

## 6. Testando

```bash
docker compose --profile testes run --rm unidade           # unidade + contrato (SQLite em memória e dublê)
docker compose --profile testes run --rm testes            # suíte HTTP contra o backend + MySQL no ar
docker compose --profile testes run --rm frontend-testes   # suíte do frontend em Node puro
```

Ou no terminal local (com Node instalado):

```bash
cd frontend && node tests/rodar.js
```

Teste de fumaça com a stack no ar:

```bash
./scripts/smoke-test.sh
```
