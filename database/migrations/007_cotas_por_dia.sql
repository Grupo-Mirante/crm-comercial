-- =====================================================================
-- CRM Comercial · Grupo Mirante de Comunicação
-- Migration 007 — limite de cotas por dia ou por mês nos formatos avulsos
-- MySQL 8.0+ · InnoDB · utf8mb4
--
-- Formatos mensais (Maxiboard, Billboard…): "cotas" continua sendo quantas cotas existem ao mesmo tempo.
-- Formatos por unidade, diária ou pacote (ex.: Publieditorial 24h) passam a escolher como o limite vale:
--   dia = no máximo N por dia (ex.: 5 publieditoriais por dia) · mes = no máximo N no mês inteiro.
-- O limite trava a venda nas PIs e alimenta o Faturamento possível (por dia: N × dias do mês).
-- =====================================================================

SET NAMES utf8mb4;

ALTER TABLE formatos_midia
    ADD COLUMN cotas_por ENUM('mes','dia') NOT NULL DEFAULT 'mes'
        COMMENT 'Formatos não mensais: o limite de cotas vale por dia ou por mês' AFTER cotas_mes;
