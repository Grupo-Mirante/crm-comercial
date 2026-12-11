-- =====================================================================
-- CRM Comercial · Grupo Mirante de Comunicação
-- Seed 070 — Rede Mirante TV: patrocínio de programas de linha (lista de DEZEMBRO/2026)
--
-- Fonte: PDFs "Lista de Preços e Patrocínios" de dezembro/2026 das praças MA1, IMP, CDO e BAS.
-- Liga o bloco de patrocínio na Rede Mirante TV. Cada plano de patrocínio é um item do
-- catálogo da TV com sigla PAT.xxx (ex.: PAT.BPRA = Bom Dia Mirante) e preço de cota por
-- praça e por vinheta (3", 5", 7" ou 10"), em precos_midia tipo cota_patrocinio com
-- duracao_seg = segundos da vinheta. Valor da linha na PI = cota da vinheta × nº de cotas.
-- Planos sem preço numa praça ficam sem preço nela (a PI pede preço manual).
-- MAE e MAI não têm lista de patrocínio. Os preços podem ser editados em Cadastros → Preços.
-- Procura veículo e tabela pelo código, não pelo id. Pode ser aplicado mais de uma vez.
-- =====================================================================
SET NAMES utf8mb4;

UPDATE veiculos SET bloco_patrocinio = 1 WHERE prefixo = 'TV' AND tipo = 'TV';


-- PAT.HORA · Hora Um · vinheta
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s)
  SELECT v.id, 'PAT.HORA', 'Patrocínio Hora Um · vinheta', 'SEG/SEX', 62, '04:00', NULL FROM veiculos v WHERE v.prefixo = 'TV' AND v.tipo = 'TV'
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 10, 4050 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.HORA'
  ON DUPLICATE KEY UPDATE valor = 4050;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 1881 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.HORA'
  ON DUPLICATE KEY UPDATE valor = 1881;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 2277 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.HORA'
  ON DUPLICATE KEY UPDATE valor = 2277;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 1023 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.HORA'
  ON DUPLICATE KEY UPDATE valor = 1023;

-- PAT.HORAD · Hora Um (TV + digital) · PASS (10")
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s)
  SELECT v.id, 'PAT.HORAD', 'Patrocínio Hora Um (TV + digital) · PASS (10")', 'SEG/SEX', 62, '04:00', NULL FROM veiculos v WHERE v.prefixo = 'TV' AND v.tipo = 'TV'
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 10, 4455 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.HORAD'
  ON DUPLICATE KEY UPDATE valor = 4455;

-- PAT.BPRA · Bom Dia Mirante · ABE + ENC
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s)
  SELECT v.id, 'PAT.BPRA', 'Patrocínio Bom Dia Mirante · ABE + ENC', 'SEG/SEX', 62, '06:00', NULL FROM veiculos v WHERE v.prefixo = 'TV' AND v.tipo = 'TV'
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 9691 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BPRA'
  ON DUPLICATE KEY UPDATE valor = 9691;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 14537 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BPRA'
  ON DUPLICATE KEY UPDATE valor = 14537;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 15506 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BPRA'
  ON DUPLICATE KEY UPDATE valor = 15506;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 2057 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BPRA'
  ON DUPLICATE KEY UPDATE valor = 2057;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 3086 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BPRA'
  ON DUPLICATE KEY UPDATE valor = 3086;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 3291 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BPRA'
  ON DUPLICATE KEY UPDATE valor = 3291;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 2552 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BPRA'
  ON DUPLICATE KEY UPDATE valor = 2552;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 3828 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BPRA'
  ON DUPLICATE KEY UPDATE valor = 3828;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 4083 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BPRA'
  ON DUPLICATE KEY UPDATE valor = 4083;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 792 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BPRA'
  ON DUPLICATE KEY UPDATE valor = 792;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 1188 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BPRA'
  ON DUPLICATE KEY UPDATE valor = 1188;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 1267 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BPRA'
  ON DUPLICATE KEY UPDATE valor = 1267;

-- PAT.BESTAR · Quadro Bem Estar (Encontro) · VH BLOCO
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s)
  SELECT v.id, 'PAT.BESTAR', 'Patrocínio Quadro Bem Estar (Encontro) · VH BLOCO', 'SEG/SEX', 62, NULL, NULL FROM veiculos v WHERE v.prefixo = 'TV' AND v.tipo = 'TV'
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 6428 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BESTAR'
  ON DUPLICATE KEY UPDATE valor = 6428;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 6856 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BESTAR'
  ON DUPLICATE KEY UPDATE valor = 6856;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 2138 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BESTAR'
  ON DUPLICATE KEY UPDATE valor = 2138;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 2280 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BESTAR'
  ON DUPLICATE KEY UPDATE valor = 2280;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 1425 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BESTAR'
  ON DUPLICATE KEY UPDATE valor = 1425;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 1520 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BESTAR'
  ON DUPLICATE KEY UPDATE valor = 1520;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 600 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BESTAR'
  ON DUPLICATE KEY UPDATE valor = 600;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 640 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BESTAR'
  ON DUPLICATE KEY UPDATE valor = 640;

-- PAT.ENCT · Encontro · ABE + ENC
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s)
  SELECT v.id, 'PAT.ENCT', 'Patrocínio Encontro · ABE + ENC', 'SEG/SEX', 62, '09:30', NULL FROM veiculos v WHERE v.prefixo = 'TV' AND v.tipo = 'TV'
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 8570 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.ENCT'
  ON DUPLICATE KEY UPDATE valor = 8570;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 12855 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.ENCT'
  ON DUPLICATE KEY UPDATE valor = 12855;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 13712 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.ENCT'
  ON DUPLICATE KEY UPDATE valor = 13712;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 2850 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.ENCT'
  ON DUPLICATE KEY UPDATE valor = 2850;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 4275 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.ENCT'
  ON DUPLICATE KEY UPDATE valor = 4275;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 4560 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.ENCT'
  ON DUPLICATE KEY UPDATE valor = 4560;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 1900 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.ENCT'
  ON DUPLICATE KEY UPDATE valor = 1900;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 2850 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.ENCT'
  ON DUPLICATE KEY UPDATE valor = 2850;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 3040 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.ENCT'
  ON DUPLICATE KEY UPDATE valor = 3040;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 800 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.ENCT'
  ON DUPLICATE KEY UPDATE valor = 800;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 1200 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.ENCT'
  ON DUPLICATE KEY UPDATE valor = 1200;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 1280 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.ENCT'
  ON DUPLICATE KEY UPDATE valor = 1280;

-- PAT.MAVO · Mais Você · PASS + ENC
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s)
  SELECT v.id, 'PAT.MAVO', 'Patrocínio Mais Você · PASS + ENC', 'SEG/SEX', 62, '10:35', NULL FROM veiculos v WHERE v.prefixo = 'TV' AND v.tipo = 'TV'
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 11240 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.MAVO'
  ON DUPLICATE KEY UPDATE valor = 11240;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 16860 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.MAVO'
  ON DUPLICATE KEY UPDATE valor = 16860;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 17984 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.MAVO'
  ON DUPLICATE KEY UPDATE valor = 17984;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 2360 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.MAVO'
  ON DUPLICATE KEY UPDATE valor = 2360;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 4425 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.MAVO'
  ON DUPLICATE KEY UPDATE valor = 4425;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 4573 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.MAVO'
  ON DUPLICATE KEY UPDATE valor = 4573;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 1712 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.MAVO'
  ON DUPLICATE KEY UPDATE valor = 1712;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 3210 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.MAVO'
  ON DUPLICATE KEY UPDATE valor = 3210;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 3317 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.MAVO'
  ON DUPLICATE KEY UPDATE valor = 3317;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 712 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.MAVO'
  ON DUPLICATE KEY UPDATE valor = 712;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 1335 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.MAVO'
  ON DUPLICATE KEY UPDATE valor = 1335;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 1380 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.MAVO'
  ON DUPLICATE KEY UPDATE valor = 1380;

-- PAT.PTV1 · JMTV 1ª Edição · ABE + ENC
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s)
  SELECT v.id, 'PAT.PTV1', 'Patrocínio JMTV 1ª Edição · ABE + ENC', 'SEG/SÁB', 126, '11:45', NULL FROM veiculos v WHERE v.prefixo = 'TV' AND v.tipo = 'TV'
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 33053 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.PTV1'
  ON DUPLICATE KEY UPDATE valor = 33053;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 49579 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.PTV1'
  ON DUPLICATE KEY UPDATE valor = 49579;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 52884 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.PTV1'
  ON DUPLICATE KEY UPDATE valor = 52884;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 7537 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.PTV1'
  ON DUPLICATE KEY UPDATE valor = 7537;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 11306 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.PTV1'
  ON DUPLICATE KEY UPDATE valor = 11306;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 12060 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.PTV1'
  ON DUPLICATE KEY UPDATE valor = 12060;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 3736 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.PTV1'
  ON DUPLICATE KEY UPDATE valor = 3736;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 5603 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.PTV1'
  ON DUPLICATE KEY UPDATE valor = 5603;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 5977 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.PTV1'
  ON DUPLICATE KEY UPDATE valor = 5977;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 1716 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.PTV1'
  ON DUPLICATE KEY UPDATE valor = 1716;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 2574 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.PTV1'
  ON DUPLICATE KEY UPDATE valor = 2574;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 2746 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.PTV1'
  ON DUPLICATE KEY UPDATE valor = 2746;

-- PAT.GESP · Globo Esporte · ABE + ENC
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s)
  SELECT v.id, 'PAT.GESP', 'Patrocínio Globo Esporte · ABE + ENC', 'SEG/SÁB', 126, '13:00', NULL FROM veiculos v WHERE v.prefixo = 'TV' AND v.tipo = 'TV'
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 53568 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.GESP'
  ON DUPLICATE KEY UPDATE valor = 53568;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 12499 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.GESP'
  ON DUPLICATE KEY UPDATE valor = 12499;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 7046 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.GESP'
  ON DUPLICATE KEY UPDATE valor = 7046;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 2170 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.GESP'
  ON DUPLICATE KEY UPDATE valor = 2170;

-- PAT.GESPD · Globo Esporte (digital) · ABE + ENC
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s)
  SELECT v.id, 'PAT.GESPD', 'Patrocínio Globo Esporte (digital) · ABE + ENC', 'SEG/SÁB', 126, '13:00', NULL FROM veiculos v WHERE v.prefixo = 'TV' AND v.tipo = 'TV'
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 8035 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.GESPD'
  ON DUPLICATE KEY UPDATE valor = 8035;

-- PAT.JHOJ · Jornal Hoje · VH PAT / VH BLOCO
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s)
  SELECT v.id, 'PAT.JHOJ', 'Patrocínio Jornal Hoje · VH PAT / VH BLOCO', 'SEG/SÁB', 126, '13:25', NULL FROM veiculos v WHERE v.prefixo = 'TV' AND v.tipo = 'TV'
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 56786 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.JHOJ'
  ON DUPLICATE KEY UPDATE valor = 56786;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 10, 12524 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.JHOJ'
  ON DUPLICATE KEY UPDATE valor = 12524;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 4584 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.JHOJ'
  ON DUPLICATE KEY UPDATE valor = 4584;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 10, 8220 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.JHOJ'
  ON DUPLICATE KEY UPDATE valor = 8220;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 3056 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.JHOJ'
  ON DUPLICATE KEY UPDATE valor = 3056;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 10, 3056 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.JHOJ'
  ON DUPLICATE KEY UPDATE valor = 3056;

-- PAT.N15H · Novela das 15h · ABE + ENC
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s)
  SELECT v.id, 'PAT.N15H', 'Patrocínio Novela das 15h · ABE + ENC', 'SEG/SÁB', 126, '14:45', NULL FROM veiculos v WHERE v.prefixo = 'TV' AND v.tipo = 'TV'
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 23094 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.N15H'
  ON DUPLICATE KEY UPDATE valor = 23094;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 5328 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.N15H'
  ON DUPLICATE KEY UPDATE valor = 5328;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 4428 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.N15H'
  ON DUPLICATE KEY UPDATE valor = 4428;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 1710 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.N15H'
  ON DUPLICATE KEY UPDATE valor = 1710;

-- PAT.TARA · Sessão da Tarde · ABE + ENC
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s)
  SELECT v.id, 'PAT.TARA', 'Patrocínio Sessão da Tarde · ABE + ENC', 'SEG/SEX', 62, '15:25', NULL FROM veiculos v WHERE v.prefixo = 'TV' AND v.tipo = 'TV'
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 8630 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.TARA'
  ON DUPLICATE KEY UPDATE valor = 8630;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 12945 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.TARA'
  ON DUPLICATE KEY UPDATE valor = 12945;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 13808 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.TARA'
  ON DUPLICATE KEY UPDATE valor = 13808;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 2210 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.TARA'
  ON DUPLICATE KEY UPDATE valor = 2210;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 3315 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.TARA'
  ON DUPLICATE KEY UPDATE valor = 3315;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 3536 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.TARA'
  ON DUPLICATE KEY UPDATE valor = 3536;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 1790 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.TARA'
  ON DUPLICATE KEY UPDATE valor = 1790;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 2685 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.TARA'
  ON DUPLICATE KEY UPDATE valor = 2685;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 2864 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.TARA'
  ON DUPLICATE KEY UPDATE valor = 2864;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 740 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.TARA'
  ON DUPLICATE KEY UPDATE valor = 740;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 1110 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.TARA'
  ON DUPLICATE KEY UPDATE valor = 1110;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 1184 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.TARA'
  ON DUPLICATE KEY UPDATE valor = 1184;

-- PAT.VALE · Vale a Pena Ver de Novo · PASS + VEA
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s)
  SELECT v.id, 'PAT.VALE', 'Patrocínio Vale a Pena Ver de Novo · PASS + VEA', 'SEG/SEX', 62, NULL, NULL FROM veiculos v WHERE v.prefixo = 'TV' AND v.tipo = 'TV'
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 28868 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.VALE'
  ON DUPLICATE KEY UPDATE valor = 28868;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 6660 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.VALE'
  ON DUPLICATE KEY UPDATE valor = 6660;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 6390 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.VALE'
  ON DUPLICATE KEY UPDATE valor = 6390;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 2160 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.VALE'
  ON DUPLICATE KEY UPDATE valor = 2160;

-- PAT.PTV2 · JMTV 2ª Edição (seg a sáb) · ABE + ENC
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s)
  SELECT v.id, 'PAT.PTV2', 'Patrocínio JMTV 2ª Edição (seg a sáb) · ABE + ENC', 'SEG/SÁB', 126, '19:10', NULL FROM veiculos v WHERE v.prefixo = 'TV' AND v.tipo = 'TV'
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 63059 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.PTV2'
  ON DUPLICATE KEY UPDATE valor = 63059;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 94588 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.PTV2'
  ON DUPLICATE KEY UPDATE valor = 94588;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 100894 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.PTV2'
  ON DUPLICATE KEY UPDATE valor = 100894;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 12712 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.PTV2'
  ON DUPLICATE KEY UPDATE valor = 12712;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 19067 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.PTV2'
  ON DUPLICATE KEY UPDATE valor = 19067;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 20339 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.PTV2'
  ON DUPLICATE KEY UPDATE valor = 20339;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 8389 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.PTV2'
  ON DUPLICATE KEY UPDATE valor = 8389;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 12583 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.PTV2'
  ON DUPLICATE KEY UPDATE valor = 12583;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 13422 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.PTV2'
  ON DUPLICATE KEY UPDATE valor = 13422;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 2871 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.PTV2'
  ON DUPLICATE KEY UPDATE valor = 2871;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 4307 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.PTV2'
  ON DUPLICATE KEY UPDATE valor = 4307;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 4594 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.PTV2'
  ON DUPLICATE KEY UPDATE valor = 4594;

-- PAT.N18H · Novela das 6 (seg a sáb) · VEA (10")
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s)
  SELECT v.id, 'PAT.N18H', 'Patrocínio Novela das 6 (seg a sáb) · VEA (10")', 'SEG/SÁB', 126, '18:25', NULL FROM veiculos v WHERE v.prefixo = 'TV' AND v.tipo = 'TV'
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 10, 51072 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.N18H'
  ON DUPLICATE KEY UPDATE valor = 51072;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 10, 9021 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.N18H'
  ON DUPLICATE KEY UPDATE valor = 9021;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 10, 9021 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.N18H'
  ON DUPLICATE KEY UPDATE valor = 9021;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 10, 3135 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.N18H'
  ON DUPLICATE KEY UPDATE valor = 3135;

-- PAT.N19H · Novela das 7 (seg a sáb) · VEA (10")
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s)
  SELECT v.id, 'PAT.N19H', 'Patrocínio Novela das 7 (seg a sáb) · VEA (10")', 'SEG/SÁB', 126, '19:40', NULL FROM veiculos v WHERE v.prefixo = 'TV' AND v.tipo = 'TV'
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 10, 77886 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.N19H'
  ON DUPLICATE KEY UPDATE valor = 77886;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 10, 15564 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.N19H'
  ON DUPLICATE KEY UPDATE valor = 15564;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 10, 11823 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.N19H'
  ON DUPLICATE KEY UPDATE valor = 11823;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 10, 4449 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.N19H'
  ON DUPLICATE KEY UPDATE valor = 4449;

-- PAT.N20H · Novela das 9 (seg a sáb) · VEA (10")
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s)
  SELECT v.id, 'PAT.N20H', 'Patrocínio Novela das 9 (seg a sáb) · VEA (10")', 'SEG/SÁB', 126, '21:20', NULL FROM veiculos v WHERE v.prefixo = 'TV' AND v.tipo = 'TV'
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 10, 120069 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.N20H'
  ON DUPLICATE KEY UPDATE valor = 120069;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 10, 25113 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.N20H'
  ON DUPLICATE KEY UPDATE valor = 25113;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 10, 18174 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.N20H'
  ON DUPLICATE KEY UPDATE valor = 18174;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 10, 6291 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.N20H'
  ON DUPLICATE KEY UPDATE valor = 6291;

-- PAT.REPO · Globo Repórter (8 semanas) · VH PAT
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s)
  SELECT v.id, 'PAT.REPO', 'Patrocínio Globo Repórter (8 semanas) · VH PAT', 'SEX', 32, '22:35', NULL FROM veiculos v WHERE v.prefixo = 'TV' AND v.tipo = 'TV'
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 10, 4554 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.REPO'
  ON DUPLICATE KEY UPDATE valor = 4554;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 10, 3030 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.REPO'
  ON DUPLICATE KEY UPDATE valor = 3030;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 10, 1272 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.REPO'
  ON DUPLICATE KEY UPDATE valor = 1272;

-- PAT.BOMS · Bom Dia Sábado (8 semanas) · ABE + ENC
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s)
  SELECT v.id, 'PAT.BOMS', 'Patrocínio Bom Dia Sábado (8 semanas) · ABE + ENC', 'SÁB', 64, '06:50', NULL FROM veiculos v WHERE v.prefixo = 'TV' AND v.tipo = 'TV'
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 3102 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BOMS'
  ON DUPLICATE KEY UPDATE valor = 3102;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 4653 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BOMS'
  ON DUPLICATE KEY UPDATE valor = 4653;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 4963 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BOMS'
  ON DUPLICATE KEY UPDATE valor = 4963;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 625 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BOMS'
  ON DUPLICATE KEY UPDATE valor = 625;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 937 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BOMS'
  ON DUPLICATE KEY UPDATE valor = 937;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 1000 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BOMS'
  ON DUPLICATE KEY UPDATE valor = 1000;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 810 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BOMS'
  ON DUPLICATE KEY UPDATE valor = 810;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 1214 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BOMS'
  ON DUPLICATE KEY UPDATE valor = 1214;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 1295 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BOMS'
  ON DUPLICATE KEY UPDATE valor = 1295;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 251 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BOMS'
  ON DUPLICATE KEY UPDATE valor = 251;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 376 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BOMS'
  ON DUPLICATE KEY UPDATE valor = 376;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 401 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BOMS'
  ON DUPLICATE KEY UPDATE valor = 401;

-- PAT.RMIR · Repórter Mirante · ABE + ENC
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s)
  SELECT v.id, 'PAT.RMIR', 'Patrocínio Repórter Mirante · ABE + ENC', 'SÁB', 64, '08:30', NULL FROM veiculos v WHERE v.prefixo = 'TV' AND v.tipo = 'TV'
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 1826 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.RMIR'
  ON DUPLICATE KEY UPDATE valor = 1826;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 2620 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.RMIR'
  ON DUPLICATE KEY UPDATE valor = 2620;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 2780 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.RMIR'
  ON DUPLICATE KEY UPDATE valor = 2780;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 562 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.RMIR'
  ON DUPLICATE KEY UPDATE valor = 562;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 802 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.RMIR'
  ON DUPLICATE KEY UPDATE valor = 802;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 850 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.RMIR'
  ON DUPLICATE KEY UPDATE valor = 850;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 530 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.RMIR'
  ON DUPLICATE KEY UPDATE valor = 530;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 754 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.RMIR'
  ON DUPLICATE KEY UPDATE valor = 754;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 799 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.RMIR'
  ON DUPLICATE KEY UPDATE valor = 799;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 190 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.RMIR'
  ON DUPLICATE KEY UPDATE valor = 190;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 285 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.RMIR'
  ON DUPLICATE KEY UPDATE valor = 285;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 304 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.RMIR'
  ON DUPLICATE KEY UPDATE valor = 304;

-- PAT.CASA · É de Casa (8 semanas) · VEA (10")
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s)
  SELECT v.id, 'PAT.CASA', 'Patrocínio É de Casa (8 semanas) · VEA (10")', 'SÁB', 64, '09:00', NULL FROM veiculos v WHERE v.prefixo = 'TV' AND v.tipo = 'TV'
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 10, 5034 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.CASA'
  ON DUPLICATE KEY UPDATE valor = 5034;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 10, 1524 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.CASA'
  ON DUPLICATE KEY UPDATE valor = 1524;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 10, 1104 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.CASA'
  ON DUPLICATE KEY UPDATE valor = 1104;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 10, 474 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.CASA'
  ON DUPLICATE KEY UPDATE valor = 474;

-- PAT.DAQI · Daqui · ABE + ENC
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s)
  SELECT v.id, 'PAT.DAQI', 'Patrocínio Daqui · ABE + ENC', 'SÁB', 64, '14:10', NULL FROM veiculos v WHERE v.prefixo = 'TV' AND v.tipo = 'TV'
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 3282 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.DAQI'
  ON DUPLICATE KEY UPDATE valor = 3282;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 4718 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.DAQI'
  ON DUPLICATE KEY UPDATE valor = 4718;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 5005 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.DAQI'
  ON DUPLICATE KEY UPDATE valor = 5005;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 676 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.DAQI'
  ON DUPLICATE KEY UPDATE valor = 676;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 971 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.DAQI'
  ON DUPLICATE KEY UPDATE valor = 971;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 1030 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.DAQI'
  ON DUPLICATE KEY UPDATE valor = 1030;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 556 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.DAQI'
  ON DUPLICATE KEY UPDATE valor = 556;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 801 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.DAQI'
  ON DUPLICATE KEY UPDATE valor = 801;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 850 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.DAQI'
  ON DUPLICATE KEY UPDATE valor = 850;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 188 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.DAQI'
  ON DUPLICATE KEY UPDATE valor = 188;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 282 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.DAQI'
  ON DUPLICATE KEY UPDATE valor = 282;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 301 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.DAQI'
  ON DUPLICATE KEY UPDATE valor = 301;

-- PAT.CALD · Caldeirão com Mion (8 semanas) · VEA (10")
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s)
  SELECT v.id, 'PAT.CALD', 'Patrocínio Caldeirão com Mion (8 semanas) · VEA (10")', 'SÁB', 64, '16:15', NULL FROM veiculos v WHERE v.prefixo = 'TV' AND v.tipo = 'TV'
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 10, 10920 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.CALD'
  ON DUPLICATE KEY UPDATE valor = 10920;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 10, 2106 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.CALD'
  ON DUPLICATE KEY UPDATE valor = 2106;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 10, 2004 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.CALD'
  ON DUPLICATE KEY UPDATE valor = 2004;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 10, 672 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.CALD'
  ON DUPLICATE KEY UPDATE valor = 672;

-- PAT.ALTA · Altas Horas (8 semanas) · ABE + ENC
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s)
  SELECT v.id, 'PAT.ALTA', 'Patrocínio Altas Horas (8 semanas) · ABE + ENC', 'SÁB', 64, '22:30', NULL FROM veiculos v WHERE v.prefixo = 'TV' AND v.tipo = 'TV'
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 4084 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.ALTA'
  ON DUPLICATE KEY UPDATE valor = 4084;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 6126 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.ALTA'
  ON DUPLICATE KEY UPDATE valor = 6126;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 6534 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.ALTA'
  ON DUPLICATE KEY UPDATE valor = 6534;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 1048 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.ALTA'
  ON DUPLICATE KEY UPDATE valor = 1048;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 1572 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.ALTA'
  ON DUPLICATE KEY UPDATE valor = 1572;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 1677 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.ALTA'
  ON DUPLICATE KEY UPDATE valor = 1677;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 1048 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.ALTA'
  ON DUPLICATE KEY UPDATE valor = 1048;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 1572 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.ALTA'
  ON DUPLICATE KEY UPDATE valor = 1572;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 1677 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.ALTA'
  ON DUPLICATE KEY UPDATE valor = 1677;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 320 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.ALTA'
  ON DUPLICATE KEY UPDATE valor = 320;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 480 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.ALTA'
  ON DUPLICATE KEY UPDATE valor = 480;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 512 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.ALTA'
  ON DUPLICATE KEY UPDATE valor = 512;

-- PAT.RURA · Mirante Rural · ABT + ENC
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s)
  SELECT v.id, 'PAT.RURA', 'Patrocínio Mirante Rural · ABT + ENC', 'DOM', 1, '07:35', NULL FROM veiculos v WHERE v.prefixo = 'TV' AND v.tipo = 'TV'
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 2070 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.RURA'
  ON DUPLICATE KEY UPDATE valor = 2070;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 2963 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.RURA'
  ON DUPLICATE KEY UPDATE valor = 2963;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 3142 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.RURA'
  ON DUPLICATE KEY UPDATE valor = 3142;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 836 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.RURA'
  ON DUPLICATE KEY UPDATE valor = 836;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 1192 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.RURA'
  ON DUPLICATE KEY UPDATE valor = 1192;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 1263 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.RURA'
  ON DUPLICATE KEY UPDATE valor = 1263;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 574 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.RURA'
  ON DUPLICATE KEY UPDATE valor = 574;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 829 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.RURA'
  ON DUPLICATE KEY UPDATE valor = 829;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 880 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.RURA'
  ON DUPLICATE KEY UPDATE valor = 880;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 260 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.RURA'
  ON DUPLICATE KEY UPDATE valor = 260;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 368 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.RURA'
  ON DUPLICATE KEY UPDATE valor = 368;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 390 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.RURA'
  ON DUPLICATE KEY UPDATE valor = 390;

-- PAT.AUTO · Auto Esporte (8 semanas) · VH BLOCO
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s)
  SELECT v.id, 'PAT.AUTO', 'Patrocínio Auto Esporte (8 semanas) · VH BLOCO', 'DOM', 1, '08:05', NULL FROM veiculos v WHERE v.prefixo = 'TV' AND v.tipo = 'TV'
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 11800 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.AUTO'
  ON DUPLICATE KEY UPDATE valor = 11800;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 4728 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.AUTO'
  ON DUPLICATE KEY UPDATE valor = 4728;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 3540 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.AUTO'
  ON DUPLICATE KEY UPDATE valor = 3540;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 552 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.AUTO'
  ON DUPLICATE KEY UPDATE valor = 552;

-- PAT.GRUDA · Globo Rural (anual) · VH BLOCO
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s)
  SELECT v.id, 'PAT.GRUDA', 'Patrocínio Globo Rural (anual) · VH BLOCO', 'DOM', 1, '08:40', NULL FROM veiculos v WHERE v.prefixo = 'TV' AND v.tipo = 'TV'
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 56160 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.GRUDA'
  ON DUPLICATE KEY UPDATE valor = 56160;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 26260 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.GRUDA'
  ON DUPLICATE KEY UPDATE valor = 26260;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 21320 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.GRUDA'
  ON DUPLICATE KEY UPDATE valor = 21320;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 8528 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.GRUDA'
  ON DUPLICATE KEY UPDATE valor = 8528;

-- PAT.GRUD8 · Globo Rural (8 semanas) · VH BLOCO
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s)
  SELECT v.id, 'PAT.GRUD8', 'Patrocínio Globo Rural (8 semanas) · VH BLOCO', 'DOM', 1, '08:40', NULL FROM veiculos v WHERE v.prefixo = 'TV' AND v.tipo = 'TV'
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 8640 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.GRUD8'
  ON DUPLICATE KEY UPDATE valor = 8640;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 4040 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.GRUD8'
  ON DUPLICATE KEY UPDATE valor = 4040;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 3280 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.GRUD8'
  ON DUPLICATE KEY UPDATE valor = 3280;

-- PAT.BSER · Viver Sertanejo (8 semanas) · ENC
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s)
  SELECT v.id, 'PAT.BSER', 'Patrocínio Viver Sertanejo (8 semanas) · ENC', 'DOM', 1, '10:15', NULL FROM veiculos v WHERE v.prefixo = 'TV' AND v.tipo = 'TV'
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 3144 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BSER'
  ON DUPLICATE KEY UPDATE valor = 3144;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 1587 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BSER'
  ON DUPLICATE KEY UPDATE valor = 1587;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 1053 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BSER'
  ON DUPLICATE KEY UPDATE valor = 1053;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 462 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.BSER'
  ON DUPLICATE KEY UPDATE valor = 462;

-- PAT.TMAX · Temperatura Máxima · ABT + ENC
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s)
  SELECT v.id, 'PAT.TMAX', 'Patrocínio Temperatura Máxima · ABT + ENC', 'DOM', 1, '13:55', NULL FROM veiculos v WHERE v.prefixo = 'TV' AND v.tipo = 'TV'
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 4860 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.TMAX'
  ON DUPLICATE KEY UPDATE valor = 4860;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 7290 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.TMAX'
  ON DUPLICATE KEY UPDATE valor = 7290;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 7776 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA1' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.TMAX'
  ON DUPLICATE KEY UPDATE valor = 7776;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 1344 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.TMAX'
  ON DUPLICATE KEY UPDATE valor = 1344;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 2016 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.TMAX'
  ON DUPLICATE KEY UPDATE valor = 2016;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 2150 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.TMAX'
  ON DUPLICATE KEY UPDATE valor = 2150;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 1040 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.TMAX'
  ON DUPLICATE KEY UPDATE valor = 1040;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 1560 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.TMAX'
  ON DUPLICATE KEY UPDATE valor = 1560;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 1664 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.TMAX'
  ON DUPLICATE KEY UPDATE valor = 1664;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 376 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.TMAX'
  ON DUPLICATE KEY UPDATE valor = 376;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 564 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.TMAX'
  ON DUPLICATE KEY UPDATE valor = 564;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 602 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.TMAX'
  ON DUPLICATE KEY UPDATE valor = 602;

-- PAT.ELIA · Em Família com Eliana (8 semanas) · VEA (10")
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s)
  SELECT v.id, 'PAT.ELIA', 'Patrocínio Em Família com Eliana (8 semanas) · VEA (10")', 'DOM', 1, '14:30', NULL FROM veiculos v WHERE v.prefixo = 'TV' AND v.tipo = 'TV'
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 10, 3738 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.ELIA'
  ON DUPLICATE KEY UPDATE valor = 3738;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 10, 2154 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.ELIA'
  ON DUPLICATE KEY UPDATE valor = 2154;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 10, 798 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.ELIA'
  ON DUPLICATE KEY UPDATE valor = 798;

-- PAT.DOMA · Domingo Maior · ABT + ENC
INSERT INTO programas (veiculo_id, sigla, nome, dias_exibicao, dias_mascara, faixa_horaria, indice_15s)
  SELECT v.id, 'PAT.DOMA', 'Patrocínio Domingo Maior · ABT + ENC', 'DOM', 1, '01:20', NULL FROM veiculos v WHERE v.prefixo = 'TV' AND v.tipo = 'TV'
  ON DUPLICATE KEY UPDATE nome = VALUES(nome), dias_exibicao = VALUES(dias_exibicao), dias_mascara = VALUES(dias_mascara), faixa_horaria = VALUES(faixa_horaria), ativo = 1;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 632 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.DOMA'
  ON DUPLICATE KEY UPDATE valor = 632;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 948 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.DOMA'
  ON DUPLICATE KEY UPDATE valor = 948;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 1011 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'IMP' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.DOMA'
  ON DUPLICATE KEY UPDATE valor = 1011;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 504 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.DOMA'
  ON DUPLICATE KEY UPDATE valor = 504;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 756 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.DOMA'
  ON DUPLICATE KEY UPDATE valor = 756;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 806 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'CDO' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.DOMA'
  ON DUPLICATE KEY UPDATE valor = 806;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 3, 180 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.DOMA'
  ON DUPLICATE KEY UPDATE valor = 180;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 5, 270 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.DOMA'
  ON DUPLICATE KEY UPDATE valor = 270;
INSERT INTO precos_midia (tabela_preco_id, programa_id, tipo, duracao_seg, valor)
  SELECT t.id, p.id, 'cota_patrocinio', 7, 288 FROM programas p JOIN veiculos v ON v.id = p.veiculo_id AND v.prefixo = 'TV' AND v.tipo = 'TV'
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'BAS' AND t.ano_vigencia = 2026 WHERE p.sigla = 'PAT.DOMA'
  ON DUPLICATE KEY UPDATE valor = 288;
