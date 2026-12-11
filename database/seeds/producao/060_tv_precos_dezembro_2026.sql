-- =====================================================================
-- CRM Comercial · Grupo Mirante de Comunicação
-- Seed 060 — Rede Mirante TV: lista de preços de DEZEMBRO/2026
--
-- Fonte: planilha "PI_REDE MIRANTE_Dezembro.xlsx" (aba TABELA, preço do 30" por praça),
-- conferida com a planilha da Globo "Precos Globo_2026_12.xlsx" (abrangências MA1, IMP, CDO,
-- BAS, MAE e MAI) e com os PDFs de lista de preços de MA1, IMP, CDO e BAS de dezembro/2026.
--
-- O que faz (roda depois do seed 020, uma única vez):
--   * atualiza o preço do 30" dos programas que mudaram em dezembro, nas 6 tabelas de TV 2026;
--   * cadastra os 8 especiais de fim de ano que entraram na lista, com preço e audiência.
-- Procura programa e tabela pela sigla/código, e não pelo id, para valer também numa base
-- que já teve cadastros feitos pela tela. Pode ser aplicado mais de uma vez sem duplicar nada.
-- =====================================================================
SET NAMES utf8mb4;

-- 1) Preços do 30" que mudaram em dezembro (valor anterior → novo)

-- HORA · Hora Um: MA1 302 → 292, IMP 128 → 123, CDO 155 → 149, BAS 69 → 67, MAE 654 → 631, MAI 352 → 339
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 292 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'HORA'
  ON DUPLICATE KEY UPDATE valor = 292;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 123 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'HORA'
  ON DUPLICATE KEY UPDATE valor = 123;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 149 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'HORA'
  ON DUPLICATE KEY UPDATE valor = 149;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 67 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'HORA'
  ON DUPLICATE KEY UPDATE valor = 67;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 631 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'HORA'
  ON DUPLICATE KEY UPDATE valor = 631;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 339 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'HORA'
  ON DUPLICATE KEY UPDATE valor = 339;

-- NBRA · Bom Dia Brasil: MA1 1241 → 1179, IMP 373 → 355, CDO 318 → 302, BAS 107 → 101, MAE 2039 → 1937, MAI 798 → 758
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1179 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'NBRA'
  ON DUPLICATE KEY UPDATE valor = 1179;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 355 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'NBRA'
  ON DUPLICATE KEY UPDATE valor = 355;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 302 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'NBRA'
  ON DUPLICATE KEY UPDATE valor = 302;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 101 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'NBRA'
  ON DUPLICATE KEY UPDATE valor = 101;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1937 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'NBRA'
  ON DUPLICATE KEY UPDATE valor = 1937;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 758 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'NBRA'
  ON DUPLICATE KEY UPDATE valor = 758;

-- ENCT · Encontro: MA1 1063 → 1011, IMP 353 → 336, CDO 236 → 224, BAS 99 → 94, MAE 1751 → 1665, MAI 688 → 654
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1011 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'ENCT'
  ON DUPLICATE KEY UPDATE valor = 1011;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 336 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'ENCT'
  ON DUPLICATE KEY UPDATE valor = 336;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 224 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'ENCT'
  ON DUPLICATE KEY UPDATE valor = 224;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 94 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'ENCT'
  ON DUPLICATE KEY UPDATE valor = 94;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1665 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'ENCT'
  ON DUPLICATE KEY UPDATE valor = 1665;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 654 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'ENCT'
  ON DUPLICATE KEY UPDATE valor = 654;

-- MAVO · Mais Você: MA1 1371 → 1281, IMP 360 → 336, CDO 261 → 244, BAS 109 → 101, MAE 2101 → 1962, MAI 730 → 681
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1281 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'MAVO'
  ON DUPLICATE KEY UPDATE valor = 1281;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 336 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'MAVO'
  ON DUPLICATE KEY UPDATE valor = 336;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 244 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'MAVO'
  ON DUPLICATE KEY UPDATE valor = 244;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 101 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'MAVO'
  ON DUPLICATE KEY UPDATE valor = 101;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1962 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'MAVO'
  ON DUPLICATE KEY UPDATE valor = 1962;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 681 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'MAVO'
  ON DUPLICATE KEY UPDATE valor = 681;

-- N15H · Além do Tempo: MA1 1437 → 1411, IMP 332 → 326, CDO 276 → 271, BAS 106 → 105, MAE 2151 → 2113, MAI 714 → 702
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1411 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N15H'
  ON DUPLICATE KEY UPDATE valor = 1411;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 326 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N15H'
  ON DUPLICATE KEY UPDATE valor = 326;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 271 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N15H'
  ON DUPLICATE KEY UPDATE valor = 271;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 105 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N15H'
  ON DUPLICATE KEY UPDATE valor = 105;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 2113 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N15H'
  ON DUPLICATE KEY UPDATE valor = 2113;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 702 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N15H'
  ON DUPLICATE KEY UPDATE valor = 702;

-- TARA · Sessão da Tarde: MA1 1018 → 932, IMP 261 → 239, CDO 211 → 193, BAS 87 → 80, MAE 1577 → 1444, MAI 559 → 512
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 932 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'TARA'
  ON DUPLICATE KEY UPDATE valor = 932;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 239 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'TARA'
  ON DUPLICATE KEY UPDATE valor = 239;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 193 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'TARA'
  ON DUPLICATE KEY UPDATE valor = 193;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 80 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'TARA'
  ON DUPLICATE KEY UPDATE valor = 80;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1444 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'TARA'
  ON DUPLICATE KEY UPDATE valor = 1444;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 512 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'TARA'
  ON DUPLICATE KEY UPDATE valor = 512;

-- VALE · Avenida Brasil: MA1 1488 → 1411, IMP 343 → 326, CDO 329 → 312, BAS 111 → 106, MAE 2271 → 2155, MAI 783 → 744
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1411 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'VALE'
  ON DUPLICATE KEY UPDATE valor = 1411;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 326 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'VALE'
  ON DUPLICATE KEY UPDATE valor = 326;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 312 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'VALE'
  ON DUPLICATE KEY UPDATE valor = 312;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 106 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'VALE'
  ON DUPLICATE KEY UPDATE valor = 106;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 2155 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'VALE'
  ON DUPLICATE KEY UPDATE valor = 2155;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 744 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'VALE'
  ON DUPLICATE KEY UPDATE valor = 744;

-- N18H · Lá na Minha Terra: MA1 3366 → 3189, IMP 749 → 710, CDO 599 → 567, BAS 203 → 192, MAE 4917 → 4658, MAI 1551 → 1469
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 3189 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N18H'
  ON DUPLICATE KEY UPDATE valor = 3189;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 710 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N18H'
  ON DUPLICATE KEY UPDATE valor = 710;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 567 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N18H'
  ON DUPLICATE KEY UPDATE valor = 567;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 192 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N18H'
  ON DUPLICATE KEY UPDATE valor = 192;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 4658 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N18H'
  ON DUPLICATE KEY UPDATE valor = 4658;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1469 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N18H'
  ON DUPLICATE KEY UPDATE valor = 1469;

-- JNAC · Jornal Nacional: MA1 8255 → 8115, IMP 1905 → 1872, CDO 1345 → 1322, BAS 411 → 404, MAE 11916 → 11713, MAI 3661 → 3598
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 8115 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'JNAC'
  ON DUPLICATE KEY UPDATE valor = 8115;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1872 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'JNAC'
  ON DUPLICATE KEY UPDATE valor = 1872;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1322 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'JNAC'
  ON DUPLICATE KEY UPDATE valor = 1322;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 404 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'JNAC'
  ON DUPLICATE KEY UPDATE valor = 404;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 11713 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'JNAC'
  ON DUPLICATE KEY UPDATE valor = 11713;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 3598 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'JNAC'
  ON DUPLICATE KEY UPDATE valor = 3598;

-- N20H · Quem Ama Cuida: MA1 7803 → 7666, IMP 1656 → 1627, CDO 1190 → 1169, BAS 413 → 405, MAE 11062 → 10867, MAI 3259 → 3201
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 7666 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N20H'
  ON DUPLICATE KEY UPDATE valor = 7666;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1627 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N20H'
  ON DUPLICATE KEY UPDATE valor = 1627;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1169 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N20H'
  ON DUPLICATE KEY UPDATE valor = 1169;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 405 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N20H'
  ON DUPLICATE KEY UPDATE valor = 405;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 10867 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N20H'
  ON DUPLICATE KEY UPDATE valor = 10867;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 3201 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N20H'
  ON DUPLICATE KEY UPDATE valor = 3201;

-- FGG4 · Futebol de Quarta: MA1 4876 → 5196, IMP 1005 → 1071, CDO 659 → 702, BAS 246 → 263, MAE 6786 → 7232, MAI 1910 → 2036
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 5196 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'FGG4'
  ON DUPLICATE KEY UPDATE valor = 5196;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1071 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'FGG4'
  ON DUPLICATE KEY UPDATE valor = 1071;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 702 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'FGG4'
  ON DUPLICATE KEY UPDATE valor = 702;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 263 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'FGG4'
  ON DUPLICATE KEY UPDATE valor = 263;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 7232 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'FGG4'
  ON DUPLICATE KEY UPDATE valor = 7232;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 2036 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'FGG4'
  ON DUPLICATE KEY UPDATE valor = 2036;

-- JGLO · Jornal da Globo: MA1 749 → 724, IMP 166 → 160, CDO 126 → 122, BAS 92 → 88, MAE 1133 → 1094, MAI 384 → 370
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 724 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'JGLO'
  ON DUPLICATE KEY UPDATE valor = 724;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 160 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'JGLO'
  ON DUPLICATE KEY UPDATE valor = 160;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 122 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'JGLO'
  ON DUPLICATE KEY UPDATE valor = 122;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 88 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'JGLO'
  ON DUPLICATE KEY UPDATE valor = 88;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1094 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'JGLO'
  ON DUPLICATE KEY UPDATE valor = 1094;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 370 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'JGLO'
  ON DUPLICATE KEY UPDATE valor = 370;

-- EMPR · P Empresas G Negócios: MA1 595 → 573, IMP 169 → 163, CDO 191 → 184, BAS 69 → 67, MAE 1024 → 987, MAI 429 → 414
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 573 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'EMPR'
  ON DUPLICATE KEY UPDATE valor = 573;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 163 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'EMPR'
  ON DUPLICATE KEY UPDATE valor = 163;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 184 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'EMPR'
  ON DUPLICATE KEY UPDATE valor = 184;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 67 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'EMPR'
  ON DUPLICATE KEY UPDATE valor = 67;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 987 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'EMPR'
  ON DUPLICATE KEY UPDATE valor = 987;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 414 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'EMPR'
  ON DUPLICATE KEY UPDATE valor = 414;

-- CASA · É de Casa: MA1 940 → 906, IMP 284 → 274, CDO 206 → 199, BAS 88 → 85, MAE 1518 → 1464, MAI 578 → 558
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 906 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'CASA'
  ON DUPLICATE KEY UPDATE valor = 906;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 274 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'CASA'
  ON DUPLICATE KEY UPDATE valor = 274;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 199 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'CASA'
  ON DUPLICATE KEY UPDATE valor = 199;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 85 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'CASA'
  ON DUPLICATE KEY UPDATE valor = 85;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1464 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'CASA'
  ON DUPLICATE KEY UPDATE valor = 1464;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 558 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'CASA'
  ON DUPLICATE KEY UPDATE valor = 558;

-- CALD · Caldeirão com Mion: MA1 2220 → 1929, IMP 428 → 372, CDO 407 → 354, BAS 137 → 119, MAE 3192 → 2774, MAI 972 → 845
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1929 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'CALD'
  ON DUPLICATE KEY UPDATE valor = 1929;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 372 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'CALD'
  ON DUPLICATE KEY UPDATE valor = 372;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 354 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'CALD'
  ON DUPLICATE KEY UPDATE valor = 354;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 119 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'CALD'
  ON DUPLICATE KEY UPDATE valor = 119;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 2774 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'CALD'
  ON DUPLICATE KEY UPDATE valor = 2774;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 845 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'CALD'
  ON DUPLICATE KEY UPDATE valor = 845;

-- N18S · Lá na Minha Terra: MA1 2395 → 2485, IMP 520 → 540, CDO 405 → 420, BAS 164 → 171, MAE 3484 → 3616, MAI 1089 → 1131
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 2485 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N18S'
  ON DUPLICATE KEY UPDATE valor = 2485;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 540 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N18S'
  ON DUPLICATE KEY UPDATE valor = 540;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 420 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N18S'
  ON DUPLICATE KEY UPDATE valor = 420;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 171 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N18S'
  ON DUPLICATE KEY UPDATE valor = 171;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 3616 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N18S'
  ON DUPLICATE KEY UPDATE valor = 3616;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1131 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N18S'
  ON DUPLICATE KEY UPDATE valor = 1131;

-- N19S · Por Você: MA1 3776 → 3633, IMP 676 → 651, CDO 648 → 623, BAS 205 → 197, MAE 5305 → 5104, MAI 1529 → 1471
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 3633 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N19S'
  ON DUPLICATE KEY UPDATE valor = 3633;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 651 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N19S'
  ON DUPLICATE KEY UPDATE valor = 651;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 623 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N19S'
  ON DUPLICATE KEY UPDATE valor = 623;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 197 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N19S'
  ON DUPLICATE KEY UPDATE valor = 197;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 5104 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N19S'
  ON DUPLICATE KEY UPDATE valor = 5104;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1471 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N19S'
  ON DUPLICATE KEY UPDATE valor = 1471;

-- JNAS · Jornal Nacional: MA1 6896 → 6667, IMP 1440 → 1392, CDO 1140 → 1102, BAS 360 → 348, MAE 9836 → 9509, MAI 2940 → 2842
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 6667 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'JNAS'
  ON DUPLICATE KEY UPDATE valor = 6667;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1392 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'JNAS'
  ON DUPLICATE KEY UPDATE valor = 1392;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1102 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'JNAS'
  ON DUPLICATE KEY UPDATE valor = 1102;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 348 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'JNAS'
  ON DUPLICATE KEY UPDATE valor = 348;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 9509 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'JNAS'
  ON DUPLICATE KEY UPDATE valor = 9509;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 2842 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'JNAS'
  ON DUPLICATE KEY UPDATE valor = 2842;

-- N20S · Quem Ama Cuida: MA1 6494 → 6378, IMP 1239 → 1217, CDO 939 → 922, BAS 321 → 316, MAE 8993 → 8833, MAI 2499 → 2455
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 6378 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N20S'
  ON DUPLICATE KEY UPDATE valor = 6378;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1217 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N20S'
  ON DUPLICATE KEY UPDATE valor = 1217;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 922 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N20S'
  ON DUPLICATE KEY UPDATE valor = 922;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 316 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N20S'
  ON DUPLICATE KEY UPDATE valor = 316;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 8833 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N20S'
  ON DUPLICATE KEY UPDATE valor = 8833;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 2455 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'N20S'
  ON DUPLICATE KEY UPDATE valor = 2455;

-- ALTA · Altas Horas: MA1 1286 → 1144, IMP 299 → 265, CDO 330 → 293, BAS 101 → 90, MAE 2016 → 1792, MAI 730 → 648
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1144 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'ALTA'
  ON DUPLICATE KEY UPDATE valor = 1144;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 265 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'ALTA'
  ON DUPLICATE KEY UPDATE valor = 265;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 293 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'ALTA'
  ON DUPLICATE KEY UPDATE valor = 293;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 90 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'ALTA'
  ON DUPLICATE KEY UPDATE valor = 90;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1792 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'ALTA'
  ON DUPLICATE KEY UPDATE valor = 1792;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 648 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'ALTA'
  ON DUPLICATE KEY UPDATE valor = 648;

-- BSER · Viver Sertanejo: MA1 1153 → 1132, IMP 582 → 571, CDO 386 → 379, BAS 169 → 166, MAE 2290 → 2248, MAI 1137 → 1116
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1132 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'BSER'
  ON DUPLICATE KEY UPDATE valor = 1132;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 571 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'BSER'
  ON DUPLICATE KEY UPDATE valor = 571;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 379 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'BSER'
  ON DUPLICATE KEY UPDATE valor = 379;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 166 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'BSER'
  ON DUPLICATE KEY UPDATE valor = 166;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 2248 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'BSER'
  ON DUPLICATE KEY UPDATE valor = 2248;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1116 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'BSER'
  ON DUPLICATE KEY UPDATE valor = 1116;

-- ESPO · Esporte Espetacular: MA1 2337 → 2296, IMP 727 → 714, CDO 451 → 443, BAS 110 → 108, MAE 3625 → 3561, MAI 1288 → 1265
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 2296 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'ESPO'
  ON DUPLICATE KEY UPDATE valor = 2296;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 714 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'ESPO'
  ON DUPLICATE KEY UPDATE valor = 714;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 443 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'ESPO'
  ON DUPLICATE KEY UPDATE valor = 443;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 108 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'ESPO'
  ON DUPLICATE KEY UPDATE valor = 108;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 3561 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'ESPO'
  ON DUPLICATE KEY UPDATE valor = 3561;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1265 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'ESPO'
  ON DUPLICATE KEY UPDATE valor = 1265;

-- TMAX · Temperatura Máxima: MA1 1300 → 1264, IMP 360 → 349, CDO 278 → 270, BAS 101 → 98, MAE 2039 → 1981, MAI 739 → 717
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1264 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'TMAX'
  ON DUPLICATE KEY UPDATE valor = 1264;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 349 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'TMAX'
  ON DUPLICATE KEY UPDATE valor = 349;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 270 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'TMAX'
  ON DUPLICATE KEY UPDATE valor = 270;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 98 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'TMAX'
  ON DUPLICATE KEY UPDATE valor = 98;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1981 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'TMAX'
  ON DUPLICATE KEY UPDATE valor = 1981;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 717 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'TMAX'
  ON DUPLICATE KEY UPDATE valor = 717;

-- DOM1 · Domingão com Huck (Parte 1): MA1 3090 → 2975, IMP 673 → 648, CDO 388 → 373, BAS 144 → 138, MAE 4295 → 4134, MAI 1205 → 1159
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 2975 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'DOM1'
  ON DUPLICATE KEY UPDATE valor = 2975;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 648 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'DOM1'
  ON DUPLICATE KEY UPDATE valor = 648;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 373 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'DOM1'
  ON DUPLICATE KEY UPDATE valor = 373;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 138 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'DOM1'
  ON DUPLICATE KEY UPDATE valor = 138;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 4134 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'DOM1'
  ON DUPLICATE KEY UPDATE valor = 4134;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1159 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'DOM1'
  ON DUPLICATE KEY UPDATE valor = 1159;

-- FGGD · Futebol Domingo: MA1 4911 → 5233, IMP 1031 → 1099, CDO 592 → 631, BAS 231 → 246, MAE 6765 → 7209, MAI 1854 → 1976
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 5233 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'FGGD'
  ON DUPLICATE KEY UPDATE valor = 5233;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1099 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'FGGD'
  ON DUPLICATE KEY UPDATE valor = 1099;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 631 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'FGGD'
  ON DUPLICATE KEY UPDATE valor = 631;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 246 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'FGGD'
  ON DUPLICATE KEY UPDATE valor = 246;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 7209 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'FGGD'
  ON DUPLICATE KEY UPDATE valor = 7209;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1976 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'FGGD'
  ON DUPLICATE KEY UPDATE valor = 1976;

-- FANT · Fantástico: MA1 7603 → 7331, IMP 1400 → 1350, CDO 993 → 958, BAS 311 → 300, MAE 10307 → 9939, MAI 2704 → 2608
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 7331 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'FANT'
  ON DUPLICATE KEY UPDATE valor = 7331;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1350 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'FANT'
  ON DUPLICATE KEY UPDATE valor = 1350;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 958 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'FANT'
  ON DUPLICATE KEY UPDATE valor = 958;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 300 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'FANT'
  ON DUPLICATE KEY UPDATE valor = 300;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 9939 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'FANT'
  ON DUPLICATE KEY UPDATE valor = 9939;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 2608 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'FANT'
  ON DUPLICATE KEY UPDATE valor = 2608;

-- 2) Especiais de fim de ano que entraram na lista de dezembro

-- SSIL · Corrida de São Silvestre
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s) VALUES (1, 'SSIL', 'Corrida de São Silvestre', 'QUI', 16, '06:00', 0.5)
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), indice_15s = VALUES(indice_15s), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 881 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'SSIL'
  ON DUPLICATE KEY UPDATE valor = 881;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 187 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'SSIL'
  ON DUPLICATE KEY UPDATE valor = 187;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 232 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'SSIL'
  ON DUPLICATE KEY UPDATE valor = 232;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 72 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'SSIL'
  ON DUPLICATE KEY UPDATE valor = 72;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1372 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'SSIL'
  ON DUPLICATE KEY UPDATE valor = 1372;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 491 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'SSIL'
  ON DUPLICATE KEY UPDATE valor = 491;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 12.9, 132841 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'SSIL'
  ON DUPLICATE KEY UPDATE grp = 12.9, impactos = 132841;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 2.61, 9757 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'SSIL'
  ON DUPLICATE KEY UPDATE grp = 2.61, impactos = 9757;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 13.68, 83324 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'SSIL'
  ON DUPLICATE KEY UPDATE grp = 13.68, impactos = 83324;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 8.87, 3489 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'SSIL'
  ON DUPLICATE KEY UPDATE grp = 8.87, impactos = 3489;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 9.595, 199979 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'SSIL'
  ON DUPLICATE KEY UPDATE grp = 9.595, impactos = 199979;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 6.29, 62480 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'SSIL'
  ON DUPLICATE KEY UPDATE grp = 6.29, impactos = 62480;

-- MIGA · Especial Amigas
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s) VALUES (1, 'MIGA', 'Especial Amigas', 'TER', 4, '22:40', 0.5)
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), indice_15s = VALUES(indice_15s), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 2710 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'MIGA'
  ON DUPLICATE KEY UPDATE valor = 2710;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 517 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'MIGA'
  ON DUPLICATE KEY UPDATE valor = 517;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 350 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'MIGA'
  ON DUPLICATE KEY UPDATE valor = 350;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 126 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'MIGA'
  ON DUPLICATE KEY UPDATE valor = 126;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 3703 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'MIGA'
  ON DUPLICATE KEY UPDATE valor = 3703;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 993 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'MIGA'
  ON DUPLICATE KEY UPDATE valor = 993;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 10.38, 141099 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'MIGA'
  ON DUPLICATE KEY UPDATE grp = 10.38, impactos = 141099;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 13.45, 56482 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'MIGA'
  ON DUPLICATE KEY UPDATE grp = 13.45, impactos = 56482;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 14.53, 111427 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'MIGA'
  ON DUPLICATE KEY UPDATE grp = 14.53, impactos = 111427;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 4.67, 2450 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'MIGA'
  ON DUPLICATE KEY UPDATE grp = 4.67, impactos = 2450;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 9.27125, 245954 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'MIGA'
  ON DUPLICATE KEY UPDATE grp = 9.27125, impactos = 245954;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 8.1625, 101819 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'MIGA'
  ON DUPLICATE KEY UPDATE grp = 8.1625, impactos = 101819;

-- EFRC · Especial Roberto Carlos
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s) VALUES (1, 'EFRC', 'Especial Roberto Carlos', 'QUA', 8, '22:40', 0.5)
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), indice_15s = VALUES(indice_15s), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 2710 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'EFRC'
  ON DUPLICATE KEY UPDATE valor = 2710;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 517 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'EFRC'
  ON DUPLICATE KEY UPDATE valor = 517;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 350 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'EFRC'
  ON DUPLICATE KEY UPDATE valor = 350;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 126 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'EFRC'
  ON DUPLICATE KEY UPDATE valor = 126;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 3703 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'EFRC'
  ON DUPLICATE KEY UPDATE valor = 3703;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 993 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'EFRC'
  ON DUPLICATE KEY UPDATE valor = 993;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 23.4, 311456 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'EFRC'
  ON DUPLICATE KEY UPDATE grp = 23.4, impactos = 311456;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 18.37, 69999 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'EFRC'
  ON DUPLICATE KEY UPDATE grp = 18.37, impactos = 69999;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 17.13, 116193 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'EFRC'
  ON DUPLICATE KEY UPDATE grp = 17.13, impactos = 116193;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 7.21, 3383 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'EFRC'
  ON DUPLICATE KEY UPDATE grp = 7.21, impactos = 3383;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 17.03875, 443368 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'EFRC'
  ON DUPLICATE KEY UPDATE grp = 17.03875, impactos = 443368;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 10.6775, 119538 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'EFRC'
  ON DUPLICATE KEY UPDATE grp = 10.6775, impactos = 119538;

-- MULT · Prêmio Multishow
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s) VALUES (1, 'MULT', 'Prêmio Multishow', 'QUA', 8, NULL, 0.5)
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), indice_15s = VALUES(indice_15s), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1867 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'MULT'
  ON DUPLICATE KEY UPDATE valor = 1867;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 385 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'MULT'
  ON DUPLICATE KEY UPDATE valor = 385;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 254 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'MULT'
  ON DUPLICATE KEY UPDATE valor = 254;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 88 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'MULT'
  ON DUPLICATE KEY UPDATE valor = 88;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 2594 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'MULT'
  ON DUPLICATE KEY UPDATE valor = 2594;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 727 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'MULT'
  ON DUPLICATE KEY UPDATE valor = 727;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 16.89, 224154 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'MULT'
  ON DUPLICATE KEY UPDATE grp = 16.89, impactos = 224154;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 13.37, 50843 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'MULT'
  ON DUPLICATE KEY UPDATE grp = 13.37, impactos = 50843;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 12.48, 83324 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'MULT'
  ON DUPLICATE KEY UPDATE grp = 12.48, impactos = 83324;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 4.77, 2195 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'MULT'
  ON DUPLICATE KEY UPDATE grp = 4.77, impactos = 2195;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 12.2725, 317889 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'MULT'
  ON DUPLICATE KEY UPDATE grp = 12.2725, impactos = 317889;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 7.655, 84761 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'MULT'
  ON DUPLICATE KEY UPDATE grp = 7.655, impactos = 84761;

-- EFRE · Retrospectiva 2026
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s) VALUES (1, 'EFRE', 'Retrospectiva 2026', 'QUA', 8, '22:40', 0.5)
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), indice_15s = VALUES(indice_15s), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 2710 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'EFRE'
  ON DUPLICATE KEY UPDATE valor = 2710;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 517 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'EFRE'
  ON DUPLICATE KEY UPDATE valor = 517;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 350 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'EFRE'
  ON DUPLICATE KEY UPDATE valor = 350;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 126 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'EFRE'
  ON DUPLICATE KEY UPDATE valor = 126;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 3703 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'EFRE'
  ON DUPLICATE KEY UPDATE valor = 3703;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 993 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'EFRE'
  ON DUPLICATE KEY UPDATE valor = 993;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 21.65, 287389 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'EFRE'
  ON DUPLICATE KEY UPDATE grp = 21.65, impactos = 287389;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 17.69, 66329 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'EFRE'
  ON DUPLICATE KEY UPDATE grp = 17.69, impactos = 66329;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 15.59, 104525 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'EFRE'
  ON DUPLICATE KEY UPDATE grp = 15.59, impactos = 104525;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 6.36, 2927 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'EFRE'
  ON DUPLICATE KEY UPDATE grp = 6.36, impactos = 2927;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 15.78, 408152 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'EFRE'
  ON DUPLICATE KEY UPDATE grp = 15.78, impactos = 408152;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 9.91, 109290 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'EFRE'
  ON DUPLICATE KEY UPDATE grp = 9.91, impactos = 109290;

-- REVE · Show da Virada
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s) VALUES (1, 'REVE', 'Show da Virada', 'QUI', 16, '22:25', 0.5)
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), indice_15s = VALUES(indice_15s), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 2710 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'REVE'
  ON DUPLICATE KEY UPDATE valor = 2710;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 517 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'REVE'
  ON DUPLICATE KEY UPDATE valor = 517;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 350 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'REVE'
  ON DUPLICATE KEY UPDATE valor = 350;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 126 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'REVE'
  ON DUPLICATE KEY UPDATE valor = 126;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 3703 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'REVE'
  ON DUPLICATE KEY UPDATE valor = 3703;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 993 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'REVE'
  ON DUPLICATE KEY UPDATE valor = 993;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 10.93, 127178 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'REVE'
  ON DUPLICATE KEY UPDATE grp = 10.93, impactos = 127178;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 11.68, 49858 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'REVE'
  ON DUPLICATE KEY UPDATE grp = 11.68, impactos = 49858;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 10.6, 74121 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'REVE'
  ON DUPLICATE KEY UPDATE grp = 10.6, impactos = 74121;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 4.52, 2195 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'REVE'
  ON DUPLICATE KEY UPDATE grp = 4.52, impactos = 2195;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 8.815, 210863 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'REVE'
  ON DUPLICATE KEY UPDATE grp = 8.815, impactos = 210863;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 6.7, 80331 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'REVE'
  ON DUPLICATE KEY UPDATE grp = 6.7, impactos = 80331;

-- SIMO · Show Simone Mendes
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s) VALUES (1, 'SIMO', 'Show Simone Mendes', 'QUA', 8, '22:40', 0.5)
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), indice_15s = VALUES(indice_15s), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 2710 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'SIMO'
  ON DUPLICATE KEY UPDATE valor = 2710;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 517 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'SIMO'
  ON DUPLICATE KEY UPDATE valor = 517;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 350 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'SIMO'
  ON DUPLICATE KEY UPDATE valor = 350;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 126 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'SIMO'
  ON DUPLICATE KEY UPDATE valor = 126;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 3703 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'SIMO'
  ON DUPLICATE KEY UPDATE valor = 3703;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 993 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'SIMO'
  ON DUPLICATE KEY UPDATE valor = 993;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 19.08, 253412 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'SIMO'
  ON DUPLICATE KEY UPDATE grp = 19.08, impactos = 253412;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 15.13, 57735 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'SIMO'
  ON DUPLICATE KEY UPDATE grp = 15.13, impactos = 57735;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 13.92, 93185 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'SIMO'
  ON DUPLICATE KEY UPDATE grp = 13.92, impactos = 93185;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 5.45, 2513 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'SIMO'
  ON DUPLICATE KEY UPDATE grp = 5.45, impactos = 2513;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 13.8525, 359361 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'SIMO'
  ON DUPLICATE KEY UPDATE grp = 13.8525, impactos = 359361;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 8.625, 95802 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'SIMO'
  ON DUPLICATE KEY UPDATE grp = 8.625, impactos = 95802;

-- XUXA · Xuxa O Último Voo
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s) VALUES (1, 'XUXA', 'Xuxa O Último Voo', 'DOM', 1, '16:20', 0.75)
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), indice_15s = VALUES(indice_15s), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 3030 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'XUXA'
  ON DUPLICATE KEY UPDATE valor = 3030;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 660 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'XUXA'
  ON DUPLICATE KEY UPDATE valor = 660;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 381 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'XUXA'
  ON DUPLICATE KEY UPDATE valor = 381;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 141 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'XUXA'
  ON DUPLICATE KEY UPDATE valor = 141;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 4212 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'XUXA'
  ON DUPLICATE KEY UPDATE valor = 4212;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, valor)
  SELECT t.id, p.id, 'base_30s', 1182 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'XUXA'
  ON DUPLICATE KEY UPDATE valor = 1182;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 23.28, 248929 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'XUXA'
  ON DUPLICATE KEY UPDATE grp = 23.28, impactos = 248929;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 9.74, 34194 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'XUXA'
  ON DUPLICATE KEY UPDATE grp = 9.74, impactos = 34194;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 19.18, 124575 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'XUXA'
  ON DUPLICATE KEY UPDATE grp = 19.18, impactos = 124575;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 11.57, 6533 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'XUXA'
  ON DUPLICATE KEY UPDATE grp = 11.57, impactos = 6533;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 16.70125, 373811 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAE' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'XUXA'
  ON DUPLICATE KEY UPDATE grp = 16.70125, impactos = 373811;
INSERT INTO programa_audiencia (programa_id, tabela_preco_id, grp, impactos)
  SELECT p.id, t.id, 10.1225, 116100 FROM programas p JOIN tabelas_precos t ON t.veiculo_id = p.veiculo_id AND t.codigo = 'MAI' AND t.ano_vigencia = 2026
  WHERE p.veiculo_id = 1 AND p.sigla = 'XUXA'
  ON DUPLICATE KEY UPDATE grp = 10.1225, impactos = 116100;
