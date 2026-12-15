-- =====================================================================
-- Poupança de mídia (migration 006): permissões.
--   poupanca.ver               ver saldos e pedir a revalidação do resíduo para o ano seguinte
--   poupanca.aprovar_residuo   aprovar ou recusar o resíduo que passa para o ano seguinte
-- =====================================================================
SET NAMES utf8mb4;

INSERT INTO permissoes (modulo, acao, descricao, ordem) VALUES
 ('poupanca', 'ver', 'Ver as poupanças de mídia (saldo por cliente e ano) e pedir a revalidação do resíduo', 74),
 ('poupanca', 'aprovar_residuo', 'Aprovar ou recusar o resíduo da poupança de mídia que passa para o ano seguinte', 75)
ON DUPLICATE KEY UPDATE descricao = VALUES(descricao);

INSERT IGNORE INTO perfil_permissoes (perfil_id, permissao_id)
SELECT p.id, m.id FROM perfis p JOIN permissoes m ON m.modulo = 'poupanca' AND m.acao = 'ver'
 WHERE p.codigo IN ('admin', 'diretor', 'gerente', 'conf', 'financeiro');

INSERT IGNORE INTO perfil_permissoes (perfil_id, permissao_id)
SELECT p.id, m.id FROM perfis p JOIN permissoes m ON m.modulo = 'poupanca' AND m.acao = 'aprovar_residuo'
 WHERE p.codigo IN ('admin', 'diretor');

INSERT INTO listas_valores (lista, valor, ordem)
SELECT 'Forma de pagamento', 'Poupança de mídia', 7 FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM listas_valores WHERE lista = 'Forma de pagamento' AND valor = 'Poupança de mídia');
