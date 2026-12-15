-- =====================================================================
-- Faturamento possível (migration 005): permissão de acesso e cotas por mês do mídia kit 2026.
-- As quantidades vêm do texto "N cotas" já cadastrado na observação dos formatos mensais
-- (ex.: Maxiboard Imirante "5 cotas", Billboard 1 "3 cotas", G1 cota de patrocínio "2 cotas").
-- O administrador ajusta tudo na própria tela (botão "Cotas à venda").
-- =====================================================================
SET NAMES utf8mb4;

INSERT INTO permissoes (modulo, acao, descricao, ordem) VALUES
 ('faturamento_possivel', 'ver', 'Ver o faturamento possível por veículo (cotas à venda, faturado e quanto falta)', 73)
ON DUPLICATE KEY UPDATE descricao = VALUES(descricao);

-- Administrador, diretoria, gerentes, Conferência e Financeiro
INSERT IGNORE INTO perfil_permissoes (perfil_id, permissao_id)
SELECT p.id, m.id FROM perfis p JOIN permissoes m ON m.modulo = 'faturamento_possivel' AND m.acao = 'ver'
 WHERE p.codigo IN ('admin', 'diretor', 'gerente', 'conf', 'financeiro');

-- Cotas mensais dos formatos que já trazem "N cota(s)" na observação
UPDATE formatos_midia
   SET cotas_mes = CAST(REGEXP_SUBSTR(observacao, '^[0-9]+') AS UNSIGNED)
 WHERE modelo = 'Mensal' AND cotas_mes IS NULL AND observacao REGEXP '^[0-9]+ cotas?([^a-z]|$)';
