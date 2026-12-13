# Sistema de Gestão de Condomínio — Moradores e Unidades

Aplicação web de **Gestão de Condomínio** com dois CRUDs completos e integrados em relacionamento **1:N**:

- **Moradores** (`nome`, `cpf`, `rg`, `nome_genitora`)
- **Unidades Habitacionais** (`bloco`, `numero_apartamento`, `andar`, `id_morador` → morador responsável)

Inclui paginação no backend e no frontend, validação dupla (navegador + API), integridade referencial no banco, navegação por abas e interface responsiva.

O projeto mantém uma arquitetura **sem frameworks** (nada de Laravel, Symfony, React, Vue, jQuery, Bootstrap, Composer ou npm em runtime): apenas Apache, PHP 8.3, MySQL 8.4 (com suporte opcional a SQLite), JavaScript (ESM), HTML, CSS e Docker.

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

Pré-requisitos: **Docker** e **Docker Compose**.

**Não é necessário criar `.env` nem criar tabelas manualmente**: o `docker-compose.yml` já possui valores padrão e o container do backend inicializa automaticamente o banco e as duas tabelas na primeira subida.

```bash
# na raiz do projeto
docker compose up -d --build
```

Aguarde `mysql`, `backend` e `frontend` ficarem `healthy` e acesse <http://localhost:8080>.

> **Atenção se a porta `3306` já estiver ocupada na sua máquina** (ex.: MySQL/MariaDB local rodando):
> suba definindo outra porta externa para o MySQL:
>
> ```bash
> DB_EXTERNAL_PORT=3307 docker compose up -d --build
> ```
>
> Opcionalmente, você pode copiar `.env.example` para `.env` e ajustar as variáveis de ambiente (`DB_EXTERNAL_PORT`, `DB_DRIVER`, credenciais e `CORS_ALLOWED_ORIGINS`).

Para parar:

```bash
docker compose down          # mantém os dados (volume mysql-data)
docker compose down -v       # apaga também o volume do banco
```

Para acompanhar logs:

```bash
docker compose logs -f backend
docker compose logs -f frontend
docker compose logs -f mysql
```

---

## 3. Estrutura do projeto

```
.
├── .env.example                    # modelo opcional de variáveis de ambiente
├── docker-compose.yml              # mysql, backend, frontend + perfis de teste
├── backend/
│   ├── Dockerfile                  # php:8.3-apache + pdo_mysql + mod_rewrite
│   ├── bin/init-db.php             # cria automaticamente as tabelas na subida
│   ├── database/
│   │   ├── schema.mysql.sql        # DDL MySQL 8+ (tabelas moradores e unidades)
│   │   └── schema.sql              # DDL SQLite (modo sqlite e testes em memória)
│   ├── docker/
│   │   ├── apache-vhost.conf       # DocumentRoot -> public/
│   │   ├── php.ini
│   │   └── entrypoint.sh           # executa init-db.php e sobe o Apache
│   ├── public/
│   │   ├── index.php               # front controller (único arquivo acessível)
│   │   └── .htaccess               # encaminha tudo para index.php
│   ├── tests/                      # suítes sem PHPUnit, assertivas próprias
│   │   ├── unidade.php             # unidade + contratos (194 casos)
│   │   ├── rodar.php               # suíte HTTP contra o container + MySQL (78 casos)
│   │   ├── contrato.php            # contrato de MoradorRepository
│   │   ├── repositorioEmMemoria.php         # dublê em memória de moradores
│   │   ├── repositorioUnidadesEmMemoria.php # dublê em memória de unidades
│   │   ├── grupos/                 # cpf, validação, resultado, rotas, serviço, erros, unidades
│   │   └── casos/                  # HTTP: crud (moradores), unidades (1:N) e protocolo
│   └── src/
│       ├── autoload.php            # autoload PSR-4 sem Composer
│       ├── Bootstrap.php           # composition root
│       ├── Routes.php              # registro genérico de recursos CRUD
│       ├── Config/                 # variáveis de ambiente
│       ├── Database/               # Connection, drivers (MySQL/SQLite), dialetos e fábrica
│       ├── Domain/                 # Morador, Unidade, páginas, Cpf, ValidationResult, validadores
│       ├── Repository/             # MoradorRepository, UnidadeRepository e implementações PDO
│       ├── Service/                # MoradorService e UnidadeService (regras de negócio)
│       ├── Controller/             # CrudController, MoradorController e UnidadeController
│       ├── Http/                   # Request, Response, Router, Cors, ErrorHandler, Presenters
│       └── Exception/              # DomainConflictException, Cpf/UnidadeConflict, NotFound, Validation
├── frontend/
│   ├── Dockerfile                  # httpd:2.4-alpine
│   ├── package.json                # metadados + script de teste (sem dependências)
│   ├── tests/                      # suíte do navegador em Node puro (128 casos)
│   │   ├── rodar.js                # runner
│   │   └── grupos/                 # cpf, validação, api, formulário, tabela, unidades, paginação
│   └── public/
│       ├── index.html
│       ├── css/style.css           # layout responsivo (tabela -> cards no mobile)
│       ├── img/background.jpg
│       └── js/
│           ├── config.js           # endereço da API
│           ├── api.js              # cliente HTTP genérico paginado (fetch injetável)
│           ├── cpf.js              # máscara e validação de CPF
│           ├── validador.js        # fachada de validadores
│           ├── validadorMorador.js # validação de moradores
│           ├── validadorUnidade.js # validação de unidades
│           ├── paginacaoUrl.js     # sincronização de paginação com a URL
│           ├── navegacaoAbas.js    # controle de abas Moradores/Unidades e hash
│           ├── controladores/
│           │   ├── moradoresController.js
│           │   └── unidadesController.js
│           ├── ui.js               # fachada da apresentação
│           ├── ui/
│           │   ├── formulario.js         # formulário de moradores
│           │   ├── tabela.js             # tabela de moradores
│           │   ├── paginacao.js          # controlador reutilizável de paginação
│           │   ├── mensagens.js          # controlador reutilizável de mensagens
│           │   ├── unidades.js           # fachada de apresentação de unidades
│           │   ├── unidadesFormulario.js # formulário e seletor de morador responsável
│           │   └── unidadesTabela.js     # tabela e formatação de andar das unidades
│           └── app.js              # composition root do navegador
└── scripts/smoke-test.sh           # teste de fumaça dos dois CRUDs com curl
```

---

## 4. API

Base: `http://localhost:8081`

| Método   | Rota              | Descrição                         | Sucesso |
| -------- | ----------------- | --------------------------------- | ------- |
| `GET`    | `/health`         | Verificação de saúde              | `200`   |
| `GET`    | `/moradores`      | Lista moradores (com paginação)   | `200`   |
| `GET`    | `/moradores/{id}` | Busca um morador                  | `200`   |
| `POST`   | `/moradores`      | Cadastra morador                  | `201`   |
| `PUT`    | `/moradores/{id}` | Atualiza morador                  | `200`   |
| `DELETE` | `/moradores/{id}` | Remove morador (409 se vinculado) | `204`   |
| `GET`    | `/unidades`       | Lista unidades (com paginação)    | `200`   |
| `GET`    | `/unidades/{id}`  | Busca uma unidade                 | `200`   |
| `POST`   | `/unidades`       | Cadastra unidade                  | `201`   |
| `PUT`    | `/unidades/{id}`  | Atualiza unidade                  | `200`   |
| `DELETE` | `/unidades/{id}`  | Remove unidade                    | `204`   |

### Paginação (`GET /moradores` e `GET /unidades`)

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

### Corpo de entrada — Moradores (`POST/PUT /moradores`)

```json
{
  "nome": "Maria da Silva",
  "cpf": "529.982.247-25",
  "rg": "12.345.678-9",
  "nome_genitora": "Ana da Silva"
}
```

O CPF pode ser enviado com ou sem máscara: a API guarda apenas os 11 dígitos. O `POST` devolve o cabeçalho `Location: /moradores/{id}`.

### Corpo de entrada e saída — Unidades (`POST/PUT /unidades`)

Entrada:

```json
{
  "bloco": "Bloco A",
  "numero_apartamento": "102",
  "andar": 1,
  "id_morador": 1
}
```

Resposta (`201` com `Location: /unidades/{id}` ou `200` no `GET`/`PUT`):

```json
{
  "data": {
    "id": 1,
    "bloco": "Bloco A",
    "numero_apartamento": "102",
    "andar": 1,
    "id_morador": 1,
    "nome_morador": "Maria da Silva"
  }
}
```

Regras de negócio de Unidades:
- Um morador pode ser responsável por várias unidades (**relacionamento 1:N**).
- `id_morador` deve existir em `moradores` (`422` se inexistente).
- A combinação `(bloco, numero_apartamento)` é única sem diferenciar maiúsculas/minúsculas (`422` / `409`).
- `andar` deve ser inteiro entre `0` (Térreo) e `200`.
- Excluir um morador que possua unidades vinculadas retorna `409 integrity_conflict` (`ON DELETE RESTRICT`).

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

Códigos: `validation_error` (422), `not_found` (404), `route_not_found` (404), `method_not_allowed` (405), `invalid_json` (400), `unsupported_media_type` (415), `cpf_conflict` (409), `unidade_conflict` (409), `integrity_conflict` (409) e `internal_error` (500).

### Exemplos com curl

```bash
# Moradores
curl "http://localhost:8081/moradores?pagina=1&por_pagina=10"

curl -X POST http://localhost:8081/moradores \
  -H 'Content-Type: application/json' \
  -d '{"nome":"Maria da Silva","cpf":"529.982.247-25","rg":"12.345.678-9","nome_genitora":"Ana da Silva"}'

# Unidades (vinculada ao morador id=1)
curl "http://localhost:8081/unidades?pagina=1&por_pagina=10"

curl -X POST http://localhost:8081/unidades \
  -H 'Content-Type: application/json' \
  -d '{"bloco":"Bloco A","numero_apartamento":"102","andar":1,"id_morador":1}'

curl -X PUT http://localhost:8081/unidades/1 \
  -H 'Content-Type: application/json' \
  -d '{"bloco":"Bloco A","numero_apartamento":"102","andar":0,"id_morador":1}'

curl -X DELETE http://localhost:8081/unidades/1
curl -X DELETE http://localhost:8081/moradores/1
```

---

## 5. Banco de dados

### Criação automática na subida

Ao subir com `docker compose up -d --build`, o container `mysql` cria automaticamente o banco `gestao_condominio` e o usuário `condominio_user`. Em seguida, o `entrypoint.sh` do `backend` executa `php /var/www/html/bin/init-db.php`, que aplica o DDL de:

- `backend/database/schema.mysql.sql` (padrão no Docker com **MySQL 8.4**)
- `backend/database/schema.sql` (quando `DB_DRIVER=sqlite` e nos testes em memória)

A execução é idempotente (`CREATE TABLE IF NOT EXISTS`), portanto **não é preciso rodar nenhum script SQL manualmente**.

### Modelo relacional (1:N)

```
moradores (1) ─────────────< (N) unidades
  id (PK)                      id (PK)
  nome                         bloco
  cpf (UNIQUE)                 numero_apartamento
  rg                           andar (CHECK >= 0)
  nome_genitora                id_morador (FK -> moradores.id, ON DELETE RESTRICT)
  criado_em                    UNIQUE (bloco, numero_apartamento)
  atualizado_em                criado_em / atualizado_em
```

### Estrutura das tabelas (MySQL 8.4 — `backend/database/schema.mysql.sql`)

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

CREATE TABLE IF NOT EXISTS unidades (
    id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    bloco              VARCHAR(20) NOT NULL,
    numero_apartamento VARCHAR(10) NOT NULL,
    andar              INT NOT NULL,
    id_morador         INT UNSIGNED NOT NULL,
    criado_em          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_unidades_bloco_apartamento (bloco, numero_apartamento),
    KEY idx_unidades_morador (id_morador),
    CONSTRAINT fk_unidades_morador
        FOREIGN KEY (id_morador) REFERENCES moradores (id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT chk_unidades_andar CHECK (andar >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

Para inspecionar as tabelas dentro do container MySQL em execução:

```bash
docker compose exec mysql mysql -ucondominio_user -pcondominio_pass gestao_condominio -e "SHOW TABLES; DESCRIBE moradores; DESCRIBE unidades;"
```

O acesso ao banco é feito exclusivamente com **PDO e prepared statements** via `PdoMoradorRepository` / `PdoUnidadeRepository`, `SqlDialect` (`MysqlDialect` / `SqliteDialect`) e `DatabaseDriverFactory`.

---

## 6. Testando

Com o Docker instalado, todas as suítes rodam sem instalar PHP ou Node na máquina:

```bash
docker compose --profile testes run --rm unidade           # 194 casos: unidade + contratos (SQLite/memória)
docker compose --profile testes run --rm testes            # 78 casos: suíte HTTP contra backend + MySQL no ar
docker compose --profile testes run --rm frontend-testes   # 128 casos: suíte do frontend em Node puro
```

Ou no terminal local (com Node instalado):

```bash
cd frontend && node tests/rodar.js
```

Teste de fumaça (cobre Moradores, Unidades, relacionamento 1:N, CORS e protocolo) com a stack no ar:

```bash
./scripts/smoke-test.sh
```

---

## 7. Solução de problemas

| Sintoma | Causa provável / solução |
| --- | --- |
| `Bind for 0.0.0.0:3306 failed: port is already allocated` | Já existe um MySQL/MariaDB local usando a porta `3306`. Rode `DB_EXTERNAL_PORT=3307 docker compose up -d --build` (ou configure `DB_EXTERNAL_PORT=3307` no `.env`). |
| Porta `8080` ou `8081` em uso | Altere o mapeamento de portas no `docker-compose.yml` e `frontend/public/js/config.js`. |
| `Não foi possível conectar ao servidor` | Aguarde o `backend` ficar `healthy` (`docker compose ps`) e confira `docker compose logs backend`. |
| Quero zerar o banco e recriar as tabelas do zero | `docker compose down -v && docker compose up -d --build` |
