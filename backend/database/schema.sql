-- Esquema do banco de dados (SQLite).
-- Executado por bin/init-db.php na subida do container; é idempotente.

CREATE TABLE IF NOT EXISTS moradores (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    nome           TEXT NOT NULL,
    cpf            TEXT NOT NULL UNIQUE,
    rg             TEXT NOT NULL,
    nome_genitora  TEXT NOT NULL,
    criado_em      TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now')),
    atualizado_em  TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now'))
);

CREATE INDEX IF NOT EXISTS idx_moradores_nome ON moradores (nome);

CREATE TABLE IF NOT EXISTS unidades (
    id                 INTEGER PRIMARY KEY AUTOINCREMENT,
    bloco              TEXT NOT NULL,
    numero_apartamento TEXT NOT NULL,
    andar              INTEGER NOT NULL CHECK (andar >= 0),
    id_morador         INTEGER NOT NULL,
    criado_em          TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now')),
    atualizado_em      TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now')),
    UNIQUE (bloco COLLATE NOCASE, numero_apartamento COLLATE NOCASE),
    FOREIGN KEY (id_morador) REFERENCES moradores (id) ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_unidades_morador ON unidades (id_morador);
