-- =====================================================================
-- CRM Comercial · Grupo Mirante de Comunicação
-- Migration 003 — Conferência só para o que não é garantido ao gerar a PI
-- MySQL 8.0+ · InnoDB · utf8mb4
--
-- Uma PI só chega à Conferência sem pendências na conferência automática. Por isso os itens do
-- checklist que o sistema já garante passam a ser só leitura (modo "automatico"). O conferente marca
-- apenas o que depende de olhar (modo "manual"), e briefing e aceite do cliente podem ser
-- completados depois da aprovação (modo "posterior"), exigidos na etapa definida em
-- configuracoes.pendencias_posteriores_exigir_em (veiculacao, faturamento ou nao).
--
-- Numa instalação nova as linhas do checklist entram depois, pelo seed 030 (já com o modo).
-- =====================================================================

SET NAMES utf8mb4;

ALTER TABLE checklist_conferencia
    ADD COLUMN modo ENUM('automatico','manual','posterior') NOT NULL DEFAULT 'manual'
        COMMENT 'automatico = garantido ao gerar a PI; manual = conferente marca; posterior = pode ser completado depois' AFTER codigos;

UPDATE checklist_conferencia SET modo = 'automatico' WHERE codigos IN ('D14', 'D15', 'D02', 'D03,D11,D12', 'D04,D05', 'D06', 'D07,D08');
UPDATE checklist_conferencia SET modo = 'manual', descricao = 'Dados do cliente iguais ao cadastro (razão social, CNPJ, endereço, e-mail de faturamento)' WHERE codigos = 'D01';
UPDATE checklist_conferencia SET modo = 'posterior', descricao = 'Entregas especiais com briefing (o aval do jurídico em sorteio já é obrigatório ao gerar)' WHERE codigos = 'D09,D13';
UPDATE checklist_conferencia SET modo = 'posterior', descricao = 'Aceite do cliente informado ou anexado' WHERE codigos = 'D10';

INSERT INTO configuracoes (chave, valor, tipo, grupo, descricao, editavel) VALUES
 ('pendencias_posteriores_exigir_em', 'veiculacao', 'texto', 'Prazos',
  'Briefing (D09) e aceite (D10) completados após a aprovação: exigir antes de "veiculacao", de "faturamento" ou "nao" (só alerta)', 1)
ON DUPLICATE KEY UPDATE chave = chave;
