-- Esquema do banco de dados (MySQL 8+).
-- Executado por bin/init-db.php na subida do container; é idempotente.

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
