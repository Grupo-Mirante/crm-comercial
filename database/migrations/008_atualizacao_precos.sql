-- =====================================================================
-- CRM Comercial · Grupo Mirante de Comunicação
-- Migration 008 — atualização da tabela de preços por planilha, por veículo, com vigência e histórico
-- MySQL 8.0+ · InnoDB · utf8mb4
--
-- Cada veículo atualiza a sua tabela no seu ritmo (Globo a cada 3 meses, Imirante raramente) enviando uma planilha.
-- Regra de vigência: o preço vale pela DATA DA VENDA (emissão da PI). Uma PI emitida hoje para veicular no mês
-- seguinte usa a tabela vigente hoje; a nova tabela passa a valer na data informada no envio ("vigente desde"),
-- que pode cair no meio do mês.
--
--   precos_atualizacoes       um envio de planilha: veículo, vigência, arquivo original (guardado para auditoria),
--                             quem enviou e quando, quem aplicou ou descartou e quando
--   precos_atualizacao_itens  o que a planilha muda (valor anterior → novo), linha a linha
--   precos_vigencias          preços datados: o cálculo da PI usa o último valor com vigente_desde <= emissão.
--                             precos_midia continua guardando o valor vigente HOJE (telas de cadastro e relatórios).
-- =====================================================================

SET NAMES utf8mb4;

CREATE TABLE precos_atualizacoes (
    id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    veiculo_id          TINYINT UNSIGNED NOT NULL,
    ano_tabela          SMALLINT UNSIGNED NOT NULL COMMENT 'Ano das tabelas/praças atualizadas',
    vigente_desde       DATE NOT NULL COMMENT 'PIs emitidas a partir desta data usam os novos preços',
    situacao            ENUM('rascunho','aplicada','descartada') NOT NULL DEFAULT 'rascunho',
    arquivo_nome        VARCHAR(200) NOT NULL COMMENT 'Nome original do arquivo enviado',
    arquivo_caminho     VARCHAR(255) NOT NULL COMMENT 'Relativo a storage/uploads (fora da pasta pública)',
    arquivo_mime        VARCHAR(120) NOT NULL,
    arquivo_tamanho     INT UNSIGNED NOT NULL,
    arquivo_sha256      CHAR(64) NOT NULL,
    observacao          VARCHAR(500) NULL,
    qtd_alterados       INT UNSIGNED NOT NULL DEFAULT 0,
    qtd_novos           INT UNSIGNED NOT NULL DEFAULT 0,
    qtd_iguais          INT UNSIGNED NOT NULL DEFAULT 0,
    qtd_nao_encontrados INT UNSIGNED NOT NULL DEFAULT 0,
    nao_encontrados     JSON NULL COMMENT 'Linhas da planilha que não casaram com programa/formato/praça',
    avisos              JSON NULL,
    enviado_por         INT UNSIGNED NOT NULL,
    enviado_em          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    aplicado_por        INT UNSIGNED NULL,
    aplicado_em         DATETIME NULL,
    descartado_por      INT UNSIGNED NULL,
    descartado_em       DATETIME NULL,
    PRIMARY KEY (id),
    KEY ix_pa_veiculo (veiculo_id, situacao, vigente_desde),
    CONSTRAINT fk_pa_veiculo FOREIGN KEY (veiculo_id) REFERENCES veiculos (id),
    CONSTRAINT fk_pa_enviado FOREIGN KEY (enviado_por) REFERENCES usuarios (id),
    CONSTRAINT fk_pa_aplicado FOREIGN KEY (aplicado_por) REFERENCES usuarios (id),
    CONSTRAINT fk_pa_descartado FOREIGN KEY (descartado_por) REFERENCES usuarios (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Histórico de envios de planilhas de preço';

CREATE TABLE precos_atualizacao_itens (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    atualizacao_id    INT UNSIGNED NOT NULL,
    linha             INT UNSIGNED NOT NULL COMMENT 'Linha da planilha',
    tabela_preco_id   SMALLINT UNSIGNED NOT NULL,
    programa_id       SMALLINT UNSIGNED NULL,
    formato_id        SMALLINT UNSIGNED NULL,
    tipo              ENUM('base_30s','duracao','cota_patrocinio','unitario') NOT NULL,
    duracao_seg       SMALLINT UNSIGNED NULL,
    valor_anterior    DECIMAL(14,2) NULL COMMENT 'Vigente na véspera da nova vigência (NULL = não tinha preço)',
    valor_novo        DECIMAL(14,2) NOT NULL,
    PRIMARY KEY (id),
    KEY ix_pai_atualizacao (atualizacao_id),
    CONSTRAINT fk_pai_atualizacao FOREIGN KEY (atualizacao_id) REFERENCES precos_atualizacoes (id) ON DELETE CASCADE,
    CONSTRAINT fk_pai_tabela   FOREIGN KEY (tabela_preco_id) REFERENCES tabelas_precos (id),
    CONSTRAINT fk_pai_programa FOREIGN KEY (programa_id) REFERENCES programas (id),
    CONSTRAINT fk_pai_formato  FOREIGN KEY (formato_id) REFERENCES formatos_midia (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE precos_vigencias (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    atualizacao_id    INT UNSIGNED NULL COMMENT 'NULL = alteração manual na tela de preços',
    tabela_preco_id   SMALLINT UNSIGNED NOT NULL,
    programa_id       SMALLINT UNSIGNED NULL,
    formato_id        SMALLINT UNSIGNED NULL,
    tipo              ENUM('base_30s','duracao','cota_patrocinio','unitario') NOT NULL,
    duracao_seg       SMALLINT UNSIGNED NULL,
    vigente_desde     DATE NOT NULL,
    valor             DECIMAL(14,2) NULL COMMENT 'NULL = sem preço a partir desta data',
    valor_anterior    DECIMAL(14,2) NULL COMMENT 'Valor antes desta vigência (usado para datas anteriores à primeira)',
    chave             VARCHAR(100) AS (CONCAT_WS(':', tabela_preco_id, IFNULL(programa_id, 0), IFNULL(formato_id, 0), tipo, IFNULL(duracao_seg, 0), vigente_desde)) STORED,
    criado_por        INT UNSIGNED NULL,
    criado_em         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_pv (chave),
    KEY ix_pv_tabela (tabela_preco_id, vigente_desde),
    CONSTRAINT fk_pv_atualizacao FOREIGN KEY (atualizacao_id) REFERENCES precos_atualizacoes (id),
    CONSTRAINT fk_pv_tabela   FOREIGN KEY (tabela_preco_id) REFERENCES tabelas_precos (id),
    CONSTRAINT fk_pv_programa FOREIGN KEY (programa_id) REFERENCES programas (id),
    CONSTRAINT fk_pv_formato  FOREIGN KEY (formato_id) REFERENCES formatos_midia (id),
    CONSTRAINT ck_pv_item CHECK ((programa_id IS NULL) <> (formato_id IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Preços datados (vigência pela data da venda)';

-- rotina diária: deixa o cadastro (precos_midia) com os preços que começam a valer no dia
INSERT IGNORE INTO configuracoes (chave, valor, tipo, grupo, descricao, editavel)
VALUES ('precos_sincronizados_em', NULL, 'texto', 'Sistema', 'Último dia em que a rotina atualizou os preços com vigência datada', 0);
