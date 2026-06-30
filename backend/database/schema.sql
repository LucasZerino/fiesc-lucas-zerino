-- =====================================================================
-- Esquema do banco - Estudo de Caso FIESC
-- PostgreSQL
-- =====================================================================

DROP TABLE IF EXISTS agendamentos CASCADE;
DROP TABLE IF EXISTS disponibilidades CASCADE;
DROP TABLE IF EXISTS horarios CASCADE;
DROP TABLE IF EXISTS users CASCADE;

-- ---------------------------------------------------------------------
-- Usuários do sistema (RQF1)
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id          SERIAL PRIMARY KEY,
    nome        VARCHAR(120) NOT NULL,
    email       VARCHAR(180) NOT NULL UNIQUE,
    senha_hash  VARCHAR(255) NOT NULL,
    perfil      VARCHAR(20)  NOT NULL CHECK (perfil IN ('administrador', 'atendente')),
    created_at  TIMESTAMP    NOT NULL DEFAULT NOW(),
    updated_at  TIMESTAMP    NOT NULL DEFAULT NOW()
);

-- ---------------------------------------------------------------------
-- Catálogo de horários (slots) - GLOBAL e cadastrado UMA vez (Decisão #2).
-- Cada linha é um slot reservável (ex.: 08:00-09:00). A duração fica explícita
-- aqui (mock: blocos de 1h), evitando duplicar definições de slot por atendente.
-- ---------------------------------------------------------------------
CREATE TABLE horarios (
    id            SERIAL PRIMARY KEY,
    hora_inicial  TIME NOT NULL,
    hora_final    TIME NOT NULL,
    ativo         BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT chk_hor_final_maior CHECK (hora_final > hora_inicial),
    CONSTRAINT uq_hor_slot UNIQUE (hora_inicial, hora_final)
);

-- ---------------------------------------------------------------------
-- Disponibilidade dos atendentes (RQF 2.2) = EXPEDIENTE por dia da semana.
-- É a faixa de trabalho do atendente (ex.: Ana, quarta, 08:00-16:00).
-- Os slots livres são o catálogo `horarios` que cabe nessa faixa (− ocupados).
-- Dia da semana: 0=Domingo ... 6=Sábado.
-- ---------------------------------------------------------------------
CREATE TABLE disponibilidades (
    id            SERIAL PRIMARY KEY,
    atendente_id  INTEGER  NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    dia_semana    SMALLINT NOT NULL CHECK (dia_semana BETWEEN 0 AND 6),
    hora_inicial  TIME     NOT NULL,
    hora_final    TIME     NOT NULL,
    ativo         BOOLEAN  NOT NULL DEFAULT TRUE,
    created_at    TIMESTAMP NOT NULL DEFAULT NOW(),
    updated_at    TIMESTAMP NOT NULL DEFAULT NOW(),
    CONSTRAINT chk_hora_final_maior CHECK (hora_final > hora_inicial),
    -- Evita expedientes idênticos duplicados para o mesmo atendente/dia.
    CONSTRAINT uq_disp_expediente UNIQUE (atendente_id, dia_semana, hora_inicial, hora_final)
);

CREATE INDEX idx_disp_atendente_dia ON disponibilidades (atendente_id, dia_semana);

-- ---------------------------------------------------------------------
-- Agendamentos (RQF 2.1 - dados de cliente são mock)
-- Usados para calcular horários ocupados (RQF 2.3)
-- ---------------------------------------------------------------------
CREATE TABLE agendamentos (
    id            SERIAL PRIMARY KEY,
    atendente_id  INTEGER  NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    cliente_nome  VARCHAR(120) NOT NULL,
    data          DATE     NOT NULL,
    hora_inicial  TIME     NOT NULL,
    hora_final    TIME     NOT NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT NOW(),
    CONSTRAINT chk_ag_hora_final_maior CHECK (hora_final > hora_inicial),
    -- Impede dupla reserva do mesmo slot (atendente/data/início) na camada de dados.
    CONSTRAINT uq_ag_slot UNIQUE (atendente_id, data, hora_inicial)
);

CREATE INDEX idx_ag_atendente_data ON agendamentos (atendente_id, data);
