-- =====================================================================
-- CRM Comercial · Grupo Mirante de Comunicação
-- Migration 006 — poupança de mídia
-- MySQL 8.0+ · InnoDB · utf8mb4
--
-- O cliente contrata um valor (ex.: R$ 50.000 por mês) e vai usando como quiser ao longo do ano.
--   · A contratação é uma PI marcada como "poupança de mídia": não tem mídia nem produto; o valor é
--     valor mensal × meses do período. Conta como crédito do cliente no ano depois de aprovada.
--   · Toda outra PI do mesmo cliente (mesmo CNPJ/CPF) com início naquele ano é abatida do saldo
--     (pis.poupanca = 'consumo'), a menos que o executivo marque "fora da poupança". Sem saldo, a PI não é gerada.
--   · A poupança fecha no ano. O que sobra (resíduo) só passa para o ano seguinte depois de revalidado
--     e aprovado (tabela poupanca_residuos); recusado, o resíduo não vira crédito.
-- As permissões entram pelo seed 070.
-- =====================================================================

SET NAMES utf8mb4;

ALTER TABLE pis
    ADD COLUMN poupanca ENUM('contratacao','consumo') NULL
        COMMENT 'Poupança de mídia: contratacao = PI que deposita o valor; consumo = PI abatida do saldo' AFTER reserva_id,
    ADD COLUMN poupanca_ano SMALLINT UNSIGNED NULL COMMENT 'Ano da poupança (ano do início da PI)' AFTER poupanca,
    ADD COLUMN poupanca_mensal DECIMAL(14,2) NULL COMMENT 'Contratação: valor por mês' AFTER poupanca_ano,
    ADD COLUMN poupanca_meses TINYINT UNSIGNED NULL COMMENT 'Contratação: meses do período' AFTER poupanca_mensal,
    ADD KEY ix_pis_poupanca (cliente_documento, poupanca_ano, poupanca);

CREATE TABLE poupanca_residuos (
    id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    cliente_documento   VARCHAR(14)  NOT NULL,
    cliente_razao       VARCHAR(160) NULL,
    ano_origem          SMALLINT UNSIGNED NOT NULL COMMENT 'Ano em que sobrou; aprovado, vira crédito em ano_origem + 1',
    valor               DECIMAL(14,2) NOT NULL COMMENT 'Resíduo pedido; na aprovação, o saldo do momento',
    situacao            ENUM('pendente','aprovado','recusado') NOT NULL DEFAULT 'pendente',
    justificativa       VARCHAR(500) NULL,
    solicitado_por      INT UNSIGNED NOT NULL,
    solicitado_em       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    decidido_por        INT UNSIGNED NULL,
    decidido_em         DATETIME NULL,
    observacao_decisao  VARCHAR(500) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_pr_cliente_ano (cliente_documento, ano_origem),
    KEY ix_pr_situacao (situacao),
    CONSTRAINT fk_pr_solicitante FOREIGN KEY (solicitado_por) REFERENCES usuarios (id),
    CONSTRAINT fk_pr_decisor     FOREIGN KEY (decidido_por) REFERENCES usuarios (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Revalidação do saldo da poupança de mídia para o ano seguinte';
