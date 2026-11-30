-- =====================================================================
-- CRM Comercial · Grupo Mirante de Comunicação
-- Migration 004 — peças digitais (G1 e Imirante) nos tamanhos da tabela
-- MySQL 8.0+ · InnoDB · utf8mb4
--
-- Cada formato digital pode exigir peças (ex.: Billboard 970x250 + Retângulo mobile 300x250).
-- Ao vender o formato, a PI passa a pedir essas peças; ao anexar, o CRM mede a imagem (largura x altura
-- em pixels) e o peso, e recusa o arquivo fora do padrão. As peças podem ser enviadas depois da aprovação:
-- entram na Conferência como pendência posterior (D12), como briefing e aceite.
-- As peças de cada formato (mídia kits 2026) entram pelo seed 050.
-- =====================================================================

SET NAMES utf8mb4;

CREATE TABLE formato_pecas (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    formato_id      SMALLINT UNSIGNED NOT NULL,
    ordem           TINYINT UNSIGNED NOT NULL DEFAULT 1,
    nome            VARCHAR(80)  NOT NULL COMMENT 'Ex.: Billboard (desktop), Retângulo mobile',
    dimensoes       VARCHAR(120) NULL COMMENT 'Tamanhos aceitos em pixels, separados por vírgula (970x250,970x150). 350x* = altura livre. Vazio = sem medição (vídeo, conteúdo)',
    peso_max_kb     SMALLINT UNSIGNED NULL COMMENT 'Peso máximo da imagem; vazio = sem limite próprio',
    arquivos        VARCHAR(80)  NOT NULL DEFAULT 'imagem,html5' COMMENT 'imagem (jpg/png/gif), html5 (zip), video (mp4/mov/avi), tag (xls/xlsx/html/txt)',
    quantidade      TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Ex.: 4 stories, 4 imagens do carrossel',
    observacao      VARCHAR(160) NULL,
    PRIMARY KEY (id),
    KEY ix_fp_formato (formato_id, ordem),
    CONSTRAINT fk_fp_formato FOREIGN KEY (formato_id) REFERENCES formatos_midia (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Peças exigidas por formato digital (tamanhos do mídia kit)';

CREATE TABLE pi_pecas (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    pi_id           INT UNSIGNED NOT NULL,
    formato_peca_id INT UNSIGNED NOT NULL,
    numero          TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Qual das N peças (ex.: story 2 de 4)',
    anexo_id        INT UNSIGNED NOT NULL,
    largura         SMALLINT UNSIGNED NULL COMMENT 'Medida no envio (imagens)',
    altura          SMALLINT UNSIGNED NULL,
    peso_kb         INT UNSIGNED NOT NULL,
    medida          TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = tamanho conferido pelo CRM; 0 = vídeo/HTML5/tag, sem medição',
    enviado_por     INT UNSIGNED NOT NULL,
    enviado_em      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_pp_pi (pi_id, formato_peca_id, numero),
    CONSTRAINT fk_pp_pi    FOREIGN KEY (pi_id) REFERENCES pis (id) ON DELETE CASCADE,
    CONSTRAINT fk_pp_peca  FOREIGN KEY (formato_peca_id) REFERENCES formato_pecas (id),
    CONSTRAINT fk_pp_anexo FOREIGN KEY (anexo_id) REFERENCES anexos (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Peças digitais enviadas para a PI (a mais recente de cada peça vale)';

ALTER TABLE anexos MODIFY tipo ENUM('aceite','briefing','comprovante','carta','juridico','peca','outro') NOT NULL;
