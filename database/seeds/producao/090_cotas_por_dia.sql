-- =====================================================================
-- Limite por dia (migration 007): Publieditorial Imirante (24h), 5 por dia.
-- Os demais limites são informados em Gestão › Faturamento possível › Cotas à venda
-- ou no cadastro do formato (Tabelas e veículos › Formatos digitais).
-- =====================================================================
SET NAMES utf8mb4;

UPDATE formatos_midia f JOIN veiculos v ON v.id = f.veiculo_id
   SET f.cotas_mes = 5, f.cotas_por = 'dia'
 WHERE v.prefixo = 'IMI' AND f.sigla = 'IPUB' AND f.cotas_mes IS NULL;
