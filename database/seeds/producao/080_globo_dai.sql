-- =====================================================================
-- Globo DAI (Dynamic Ad Insertion no Globoplay) como empresa e veículo próprios.
-- Fonte: "Globo DAI · Publicidade inteligente para a nova era da TV" (TV Mirante + Globoplay)
-- e a PI de modelo "PI DAI - OFTALMO CENTRO - NOV26 A ABR27".
--   · Compra por CPM, válida por venda direta (via PI); geotarget MA, sinal São Luís e região.
--   · CPM de tabela: 30" ou 20" = R$ 160,00 · 15" = R$ 120,00 (fator 0,75) · 6" ou 5" = R$ 64,00 (fator 0,40).
--   · Segmentações disponíveis: demográfico, editoria, interesses e sinal (lista "Segmentação (Globo DAI)").
-- Os formatos DAI que estavam dentro do G1 Maranhão continuam lá, sem alteração, para não mexer em PIs
-- e rascunhos já feitos; o administrador pode desativá-los em Cadastros > Formatos.
-- Razão social, CNPJ e dados bancários da empresa ficam a preencher pelo administrador (Cadastros > Empresas).
-- =====================================================================
SET NAMES utf8mb4;

INSERT INTO empresas (nome_curto, razao_social, cnpj, endereco, telefone, inscricao_municipal, dados_bancarios)
SELECT 'Globo DAI', NULL, NULL, NULL, '(98) 3215.5068', NULL, NULL FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM empresas WHERE nome_curto = 'Globo DAI');

INSERT INTO veiculos (nome, tipo, prefixo, empresa_id, titulo_pi, bloco_insercoes, bloco_patrocinio, bloco_digital, bloco_publicidade_legal, divide_pi_por_mes, clausula_6, clausula_7, texto_atendimento, ordem)
SELECT 'Globo DAI', 'Digital', 'DAI', e.id, 'GLOBO DAI · GLOBOPLAY', 0, 0, 1, 0, 0,
       '6. Globo DAI: vídeo inserido nos intervalos do sinal ao vivo da TV Mirante no Globoplay, com geotarget no Maranhão (sinal São Luís e região). Compra por CPM, válida somente por venda direta (via PI). Entrega determinada em impressões; os CPMs de 15" e de 6"/5" são o CPM do 30" × 0,75 e × 0,40.',
       '7. A segmentação (demográfico, editoria, interesses e sinal) é a indicada em cada linha desta PI. O material deve ser entregue na secundagem vendida, conforme especificação do contato comercial.',
       'Atendimento comercial: São Luís (98) 3215.5068.', 6
  FROM empresas e WHERE e.nome_curto = 'Globo DAI'
   AND NOT EXISTS (SELECT 1 FROM veiculos WHERE prefixo = 'DAI');

-- Tabela (geotarget MA). O ano 2026 vale também para PIs de 2027 até sair uma tabela nova.
INSERT IGNORE INTO tabelas_precos (veiculo_id, codigo, descricao, cidade, ano_vigencia, sem_tabela, ordem)
SELECT v.id, 'MA', 'Globoplay · Maranhão (geotarget)', 'São Luís - MA', 2026, 0, 1 FROM veiculos v WHERE v.prefixo = 'DAI';

-- Formatos por secundagem (CPM)
INSERT IGNORE INTO formatos_midia (veiculo_id, sigla, nome, modelo, categoria, entrega_estimada, visibilidade_pct, dispositivo, local_pagina, observacao, publicidade_legal)
SELECT v.id, x.sigla, x.nome, 'CPM', 'Globo DAI', NULL, NULL, 'Globoplay', 'GLOBOPLAY', x.obs, 0
  FROM veiculos v
  JOIN (SELECT 'DAI30' AS sigla, 'Globo DAI 30" ou 20"' AS nome, 'Fator de conversão 1 (CPM base)' AS obs
        UNION ALL SELECT 'DAI15', 'Globo DAI 15"', 'Fator de conversão 0,75 sobre o CPM do 30"'
        UNION ALL SELECT 'DAI06', 'Globo DAI 6" ou 5"', 'Fator de conversão 0,40 sobre o CPM do 30"') x
 WHERE v.prefixo = 'DAI';

INSERT IGNORE INTO precos_midia (tabela_preco_id, formato_id, tipo, valor)
SELECT t.id, f.id, 'unitario', x.valor
  FROM veiculos v
  JOIN tabelas_precos t ON t.veiculo_id = v.id AND t.codigo = 'MA' AND t.ano_vigencia = 2026
  JOIN (SELECT 'DAI30' AS sigla, 160.00 AS valor UNION ALL SELECT 'DAI15', 120.00 UNION ALL SELECT 'DAI06', 64.00) x
  JOIN formatos_midia f ON f.veiculo_id = v.id AND f.sigla = x.sigla
 WHERE v.prefixo = 'DAI';

-- Peça: um vídeo na secundagem vendida
INSERT INTO formato_pecas (formato_id, ordem, nome, dimensoes, peso_max_kb, arquivos, quantidade, observacao)
SELECT f.id, 1, 'Vídeo (Globo DAI)', NULL, NULL, 'video', 1, 'Na secundagem vendida; solicitar especificação ao contato comercial'
  FROM formatos_midia f JOIN veiculos v ON v.id = f.veiculo_id
 WHERE v.prefixo = 'DAI' AND NOT EXISTS (SELECT 1 FROM formato_pecas p WHERE p.formato_id = f.id);

-- Segmentações disponíveis (sugestões no campo "Segmentação" das linhas Globo DAI; editável em Cadastros > Listas)
INSERT IGNORE INTO listas_valores (lista, valor, ordem) VALUES
 ('Segmentação (Globo DAI)', 'Demográfico: Masculino', 1),
 ('Segmentação (Globo DAI)', 'Demográfico: Feminino', 2),
 ('Segmentação (Globo DAI)', 'Demográfico: Ambos os gêneros', 3),
 ('Segmentação (Globo DAI)', 'Demográfico: 18–24 anos', 4),
 ('Segmentação (Globo DAI)', 'Demográfico: 25–34 anos', 5),
 ('Segmentação (Globo DAI)', 'Demográfico: 35–44 anos', 6),
 ('Segmentação (Globo DAI)', 'Demográfico: 35–59 anos', 7),
 ('Segmentação (Globo DAI)', 'Demográfico: 55–60 anos', 8),
 ('Segmentação (Globo DAI)', 'Demográfico: 60+ anos', 9),
 ('Segmentação (Globo DAI)', 'Editoria: Agronegócio', 10),
 ('Segmentação (Globo DAI)', 'Editoria: Ambiente', 11),
 ('Segmentação (Globo DAI)', 'Editoria: Automotivo', 12),
 ('Segmentação (Globo DAI)', 'Editoria: Economia e Finanças', 13),
 ('Segmentação (Globo DAI)', 'Editoria: Educação', 14),
 ('Segmentação (Globo DAI)', 'Editoria: Entretenimento', 15),
 ('Segmentação (Globo DAI)', 'Editoria: Esportes', 16),
 ('Segmentação (Globo DAI)', 'Editoria: Gastronomia', 17),
 ('Segmentação (Globo DAI)', 'Editoria: Moda e Beleza', 18),
 ('Segmentação (Globo DAI)', 'Editoria: Música', 19),
 ('Segmentação (Globo DAI)', 'Editoria: Notícias', 20),
 ('Segmentação (Globo DAI)', 'Editoria: Política', 21),
 ('Segmentação (Globo DAI)', 'Editoria: Saúde e Bem-estar', 22),
 ('Segmentação (Globo DAI)', 'Editoria: Tecnologia', 23),
 ('Segmentação (Globo DAI)', 'Interesses: Celebridades', 24),
 ('Segmentação (Globo DAI)', 'Interesses: Comida e Bebida', 25),
 ('Segmentação (Globo DAI)', 'Interesses: Datas Comemorativas', 26),
 ('Segmentação (Globo DAI)', 'Interesses: Educação', 27),
 ('Segmentação (Globo DAI)', 'Interesses: Esporte', 28),
 ('Segmentação (Globo DAI)', 'Interesses: Estilo de Vida', 29),
 ('Segmentação (Globo DAI)', 'Interesses: Finanças Pessoais', 30),
 ('Segmentação (Globo DAI)', 'Interesses: Hobbies e Interesses', 31),
 ('Segmentação (Globo DAI)', 'Interesses: Moda e Estilo', 32),
 ('Segmentação (Globo DAI)', 'Interesses: Música e Áudio', 33),
 ('Segmentação (Globo DAI)', 'Interesses: Empreendedorismo', 34),
 ('Segmentação (Globo DAI)', 'Interesses: Facilidades', 35),
 ('Segmentação (Globo DAI)', 'Interesses: Gastronomia', 36),
 ('Segmentação (Globo DAI)', 'Interesses: Imobiliário', 37),
 ('Segmentação (Globo DAI)', 'Interesses: Mobilidade Urbana', 38),
 ('Segmentação (Globo DAI)', 'Interesses: Namorados', 39),
 ('Segmentação (Globo DAI)', 'Interesses: Sustentabilidade', 40),
 ('Segmentação (Globo DAI)', 'Interesses: Tecnologia', 41),
 ('Segmentação (Globo DAI)', 'Interesses: Viagem', 42),
 ('Segmentação (Globo DAI)', 'Interesses: Vida Saudável', 43),
 ('Segmentação (Globo DAI)', 'Interesses: Vídeo Game', 44),
 ('Segmentação (Globo DAI)', 'Interesses: Negócios', 45),
 ('Segmentação (Globo DAI)', 'Interesses: Notícias', 46),
 ('Segmentação (Globo DAI)', 'Interesses: Pets', 47),
 ('Segmentação (Globo DAI)', 'Interesses: Decoração', 48),
 ('Segmentação (Globo DAI)', 'Sinal: São Luís e região', 49);
