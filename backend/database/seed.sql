-- =====================================================================
-- Seed - Estudo de Caso FIESC
-- Senha padrão de todos os usuários de teste: senha123
-- Hash gerado via pgcrypto (bcrypt) - compatível com password_verify() do PHP.
-- =====================================================================

-- CURRENT_DATE/agendamentos no fuso de Brasília (alinha com a aplicação).
SET TIME ZONE 'America/Sao_Paulo';

CREATE EXTENSION IF NOT EXISTS pgcrypto;

-- ---------------------------------------------------------------------
-- Usuários: 15 no total = 1 administrador + 14 atendentes (RQF 1.1).
-- (Só existem dois perfis; com 15 usuários e 1 admin, há 14 atendentes.)
-- ---------------------------------------------------------------------
INSERT INTO users (nome, email, senha_hash, perfil) VALUES
    ('Administrador',   'admin@empresa.com',  crypt('senha123', gen_salt('bf')), 'administrador'),
    ('Ana Atendente',   'ana@empresa.com',    crypt('senha123', gen_salt('bf')), 'atendente'),
    ('Bruno Atendente', 'bruno@empresa.com',  crypt('senha123', gen_salt('bf')), 'atendente');

-- Demais atendentes (Atendente 03 .. Atendente 14) -> total 14 atendentes.
INSERT INTO users (nome, email, senha_hash, perfil)
SELECT 'Atendente ' || lpad(g::text, 2, '0'),
       'atendente'  || lpad(g::text, 2, '0') || '@empresa.com',
       crypt('senha123', gen_salt('bf')),
       'atendente'
FROM generate_series(3, 14) AS g;

-- ---------------------------------------------------------------------
-- Catálogo de horários (slots de 1h), cadastrado UMA vez. Almoço 12-13 fica
-- de fora (não é um slot reservável). Ver Decisão #2.
-- ---------------------------------------------------------------------
INSERT INTO horarios (hora_inicial, hora_final) VALUES
    (TIME '08:00', TIME '09:00'),
    (TIME '09:00', TIME '10:00'),
    (TIME '10:00', TIME '11:00'),
    (TIME '11:00', TIME '12:00'),
    (TIME '13:00', TIME '14:00'),
    (TIME '14:00', TIME '15:00'),
    (TIME '15:00', TIME '16:00'),
    (TIME '16:00', TIME '17:00'),
    (TIME '17:00', TIME '18:00');

-- ---------------------------------------------------------------------
-- Disponibilidades (RQF 2.2) = EXPEDIENTE: uma faixa por dia para TODOS os
-- atendentes, nos 7 dias da semana (0=Dom..6=Sáb), das 08:00 às 18:00.
-- (7 dias garante que haja horários no dia em que o seed roda.)
-- Os slots livres saem do catálogo `horarios` que cabe nessa faixa.
-- ---------------------------------------------------------------------
INSERT INTO disponibilidades (atendente_id, dia_semana, hora_inicial, hora_final, ativo)
SELECT u.id, d.dia, TIME '08:00', TIME '18:00', TRUE
FROM users u
CROSS JOIN generate_series(0, 6) AS d(dia)
WHERE u.perfil = 'atendente';

-- ---------------------------------------------------------------------
-- Agendamentos mock (RQF 2.1): para CADA atendente, ocupa 3 horários
-- ALEATÓRIOS no dia em que o seed roda (CURRENT_DATE). Os horários saem do
-- catálogo que cabe no expediente do atendente naquele dia (RQF 2.3).
-- ---------------------------------------------------------------------
WITH ofertados AS (
    SELECT DISTINCT d.atendente_id, h.hora_inicial AS ini, h.hora_final AS fim
    FROM disponibilidades d
    JOIN horarios h
      ON h.ativo
     AND h.hora_inicial >= d.hora_inicial
     AND h.hora_final   <= d.hora_final
    WHERE d.ativo
      AND d.dia_semana = EXTRACT(DOW FROM CURRENT_DATE)::int
),
escolhidos AS (
    SELECT atendente_id, ini, fim,
           ROW_NUMBER() OVER (PARTITION BY atendente_id ORDER BY random()) AS rn
    FROM ofertados
)
INSERT INTO agendamentos (atendente_id, cliente_nome, data, hora_inicial, hora_final)
SELECT atendente_id,
       'Cliente Mock #' || atendente_id || '-' || rn,
       CURRENT_DATE, ini, fim
FROM escolhidos
WHERE rn <= 3;
