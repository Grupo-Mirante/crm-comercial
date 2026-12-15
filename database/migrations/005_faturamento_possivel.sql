-- =====================================================================
-- CRM Comercial · Grupo Mirante de Comunicação
-- Migration 005 — faturamento possível por veículo (cotas à venda por mês)
-- MySQL 8.0+ · InnoDB · utf8mb4
--
-- Até aqui só os projetos especiais tinham quantidade de cotas. Os formatos digitais (G1 e Imirante)
-- e as cotas de patrocínio de rádio passam a ter quantas cotas o veículo põe à venda em cada mês.
-- Com isso a tela Gestão › Faturamento possível calcula, para o mês escolhido:
--   possível = cotas do mês × valor da cota (preço da tabela do ano, ou o valor de referência informado)
--   faturado = PIs aprovadas (até Faturada/Encerrada) que ocupam o mês
--   falta    = cotas livres × valor da cota
-- Vazio em cotas_mes = o item fica fora do cálculo (ex.: CPM, mídia avulsa sem limite de espaço).
-- As quantidades iniciais do mídia kit entram pelo seed 060.
-- =====================================================================

SET NAMES utf8mb4;

ALTER TABLE formatos_midia
    ADD COLUMN cotas_mes SMALLINT UNSIGNED NULL
        COMMENT 'Cotas à venda por mês (faturamento possível); vazio = fora do cálculo' AFTER entrega_estimada,
    ADD COLUMN valor_cota_ref DECIMAL(14,2) NULL
        COMMENT 'Valor da cota no faturamento possível quando difere da tabela (ex.: valor sob consulta)' AFTER cotas_mes;

ALTER TABLE programas
    ADD COLUMN cotas_mes SMALLINT UNSIGNED NULL
        COMMENT 'Cotas de patrocínio à venda por mês (faturamento possível); vazio = fora do cálculo' AFTER indice_15s,
    ADD COLUMN valor_cota_ref DECIMAL(14,2) NULL
        COMMENT 'Valor da cota de patrocínio no faturamento possível quando difere da tabela' AFTER cotas_mes;
