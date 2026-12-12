-- Esquema do banco de dados (MySQL 8+).
-- Executado por bin/init-db.php na subida do container; é idempotente.

CREATE TABLE IF NOT EXISTS pessoas (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome           VARCHAR(120) NOT NULL,
    cpf            CHAR(11) NOT NULL,
    rg             VARCHAR(20) NOT NULL,
    nome_genitora  VARCHAR(120) NOT NULL,
    criado_em      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_pessoas_cpf (cpf),
    KEY idx_pessoas_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
