-- =====================================================================
-- Opções das linhas da PI (editáveis em Cadastros > Listas):
--   · Posição no intervalo (TV). Quando a opção traz "(+N%)", o preço de tabela da linha recebe esse acréscimo.
--     Primeiríssima: +10%, ou +20% com o intervalo determinado (lista de preços da TV de dezembro/2026).
--     As demais não têm acréscimo na lista: ficam só identificadas na PI até o comercial definir.
--   · Formato programado: diferencia peças de mesmo tempo (vinheta, abertura, encerramento).
-- =====================================================================
SET NAMES utf8mb4;

INSERT IGNORE INTO listas_valores (lista, valor, ordem) VALUES
 ('Posição no intervalo (TV)', 'Primeiríssima (+10%)', 1),
 ('Posição no intervalo (TV)', 'Primeiríssima com intervalo determinado (+20%)', 2),
 ('Posição no intervalo (TV)', 'Ultíssima', 3),
 ('Posição no intervalo (TV)', 'Near live', 4),
 ('Posição no intervalo (TV)', 'ORA', 5),
 ('Formato programado', 'Comercial', 1),
 ('Formato programado', 'Vinheta', 2),
 ('Formato programado', 'Abertura', 3),
 ('Formato programado', 'Encerramento', 4);
