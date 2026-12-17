-- =====================================================================
-- Perfis Marketing e OPEC (operações comerciais: programação, checking e veiculação).
-- Até aqui a Conferência acumulava o nome "Conferência / OPEC". A OPEC passa a ter perfil próprio,
-- focado no que acontece depois da aprovação (programar, acompanhar e finalizar a veiculação);
-- a Conferência continua aprovando e devolvendo PIs, com as permissões que já tinha.
-- Nenhuma permissão nova é criada: os dois perfis usam as já existentes.
-- O administrador pode ajustar a matriz em Gestão › Permissões.
-- =====================================================================
SET NAMES utf8mb4;

INSERT INTO perfis (codigo, nome, descricao, ordem) VALUES
 ('opec',      'OPEC',      'Operações comerciais: programa a veiculação das PIs aprovadas, faz o checking e marca a veiculação finalizada.', 8),
 ('marketing', 'Marketing', 'Projetos especiais, acompanhamento de PIs e campanhas e relatórios comerciais. Sem financeiro, conferência ou criação de PI.', 9)
ON DUPLICATE KEY UPDATE nome = VALUES(nome), descricao = VALUES(descricao), ordem = VALUES(ordem);

UPDATE perfis SET nome = 'Conferência', descricao = 'Confere, aprova ou devolve PIs antes de seguirem para OPEC, Financeiro e Marketing.'
 WHERE codigo = 'conf' AND nome = 'Conferência / OPEC';

-- OPEC: vê todas as PIs (para programar), libera para programação, marca início e fim da veiculação,
-- consulta reservas, projetos e o faturamento possível (cotas ocupadas x livres). Não cria, não confere, não fatura.
INSERT IGNORE INTO perfil_permissoes (perfil_id, permissao_id)
SELECT p.id, m.id FROM perfis p JOIN permissoes m ON CONCAT(m.modulo, '.', m.acao) IN (
    'dashboard.ver','pis.ver_todas','pis.exportar',
    'operacao.programar','operacao.finalizar',
    'clientes.ver','agencias.ver','projetos.ver','reservas.ver',
    'faturamento_possivel.ver',
    'relatorios.ver','relatorios.exportar')
WHERE p.codigo = 'opec';

-- Marketing: consulta as PIs de todos (sem alterar) para acompanhar campanhas e alimentar relatórios,
-- cadastra e altera projetos especiais, consulta reservas, clientes e agências.
-- Sem financeiro, faturamento possível, poupança de mídia, conferência, operação, aprovações ou tabelas de preço.
INSERT IGNORE INTO perfil_permissoes (perfil_id, permissao_id)
SELECT p.id, m.id FROM perfis p JOIN permissoes m ON CONCAT(m.modulo, '.', m.acao) IN (
    'dashboard.ver','pis.ver_todas','pis.exportar',
    'projetos.ver','projetos.gerenciar','reservas.ver',
    'clientes.ver','agencias.ver',
    'relatorios.ver','relatorios.exportar')
WHERE p.codigo = 'marketing';
