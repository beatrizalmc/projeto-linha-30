-- Linha 30 · schema do banco (versão 1 do MVP)
-- Compatível com MySQL 5.7+ e MariaDB 10.3+ (HostGator, phpMyAdmin).
-- Somente dados fictícios. Não substitui avaliação profissional.
--
-- Convenções:
-- * Registros clínicos nunca são editados nem apagados: a correção grava
--   uma nova linha com retifica_id apontando para a anterior, que passa a
--   status_registro = 'retificado' (RF34, RNF08).
-- * Titulação guardada como denominador: 16 = 1:16. Duas diluições = fator 4.
-- * Datas clínicas em DATE; momentos de registro em DATETIME.
-- * auditoria só recebe INSERT. A aplicação nunca executa UPDATE ou DELETE nela.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS auditoria, parametros_clinicos, buscas_ativas, alertas,
  cicatrizes_sorologicas, avaliacoes_clinicas, tratamentos_parceria,
  testes_parceria, parcerias, doses, esquemas, exames, casos, gestantes,
  usuarios, ubs;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. UBS fictícias
CREATE TABLE ubs (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome          VARCHAR(120) NOT NULL,
  bairro        VARCHAR(120) NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Profissionais (RF01, RF02, RNF04)
CREATE TABLE usuarios (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome              VARCHAR(120) NOT NULL,
  email             VARCHAR(190) NOT NULL,
  senha_hash        VARCHAR(255) NOT NULL,
  perfil            ENUM('enfermeira','gestora') NOT NULL,
  ubs_id            INT UNSIGNED NULL COMMENT 'nulo para gestora (visão do município)',
  ativo             TINYINT(1) NOT NULL DEFAULT 1,
  tentativas_login  TINYINT UNSIGNED NOT NULL DEFAULT 0,
  janela_login_em   DATETIME NULL COMMENT 'início da janela de 15 min de tentativas',
  bloqueado_ate     DATETIME NULL,
  criado_em         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_usuarios_email (email),
  KEY ix_usuarios_ubs (ubs_id),
  CONSTRAINT fk_usuarios_ubs FOREIGN KEY (ubs_id) REFERENCES ubs (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Gestantes fictícias (RF04, RF05)
CREATE TABLE gestantes (
  id                     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ubs_id                 INT UNSIGNED NOT NULL,
  identificador_ficticio VARCHAR(20) NOT NULL COMMENT 'ex.: GST-0001',
  nome_ficticio          VARCHAR(120) NOT NULL,
  data_nascimento        DATE NOT NULL,
  telefone_ficticio      VARCHAR(30) NULL,
  ig_ref_tipo            ENUM('DUM','USG') NOT NULL,
  ig_ref_data            DATE NOT NULL COMMENT 'data da DUM ou do exame de referência',
  ig_ref_semanas         TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'IG na data de referência (0 para DUM)',
  ig_ref_dias            TINYINT UNSIGNED NOT NULL DEFAULT 0,
  dpp                    DATE NOT NULL COMMENT 'calculada; pode ser corrigida pela profissional',
  dpp_corrigida_por      INT UNSIGNED NULL,
  data_parto             DATE NULL COMMENT 'data efetiva do parto (R06)',
  criado_em              DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  criado_por             INT UNSIGNED NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_gestantes_ident (identificador_ficticio),
  KEY ix_gestantes_ubs (ubs_id),
  KEY ix_gestantes_nome (nome_ficticio),
  CONSTRAINT fk_gestantes_ubs FOREIGN KEY (ubs_id) REFERENCES ubs (id),
  CONSTRAINT fk_gestantes_dpp_por FOREIGN KEY (dpp_corrigida_por) REFERENCES usuarios (id),
  CONSTRAINT fk_gestantes_criado_por FOREIGN KEY (criado_por) REFERENCES usuarios (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Casos (um por gestante e gestação) (RF07–RF09, RF29, RF30)
CREATE TABLE casos (
  id                            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  gestante_id                   INT UNSIGNED NOT NULL,
  ubs_id                        INT UNSIGNED NOT NULL,
  linha                         VARCHAR(40) NOT NULL DEFAULT 'sifilis_gestacional',
  status                        ENUM('ativo','encerrado') NOT NULL DEFAULT 'ativo',
  classificacao                 ENUM('recente','tardia','pendente') NOT NULL DEFAULT 'pendente',
  classificacao_registrada_por  INT UNSIGNED NULL,
  avaliacao_individualizada     TINYINT(1) NOT NULL DEFAULT 0,
  motivo_individualizada        ENUM('alergia_dessensibilizacao','suspeita_neurossifilis','outro') NULL,
  motivo_individualizada_texto  VARCHAR(255) NULL,
  observacao                    TEXT NULL COMMENT 'ex.: cuidado compartilhado (HIV não muda o cálculo)',
  aberto_em                     DATE NOT NULL,
  aberto_por                    INT UNSIGNED NULL,
  encerramento_tipo             ENUM('parto','transferencia','perda_seguimento') NULL,
  encerrado_em                  DATE NULL,
  encerramento_detalhe          VARCHAR(255) NULL COMMENT 'destino da transferência ou justificativa',
  encerrado_por                 INT UNSIGNED NULL,
  adequacao_calculada           ENUM('adequado','inadequado','indeterminado','nao_aplicavel') NULL,
  adequacao_motivos             TEXT NULL,
  adequacao_confirmada          ENUM('adequado','inadequado','indeterminado','nao_aplicavel') NULL,
  adequacao_justificativa       TEXT NULL,
  adequacao_confirmada_por      INT UNSIGNED NULL,
  esquema_valido_id             INT UNSIGNED NULL COMMENT 'V08 fora da versão 1: preenchido só com um esquema',
  PRIMARY KEY (id),
  KEY ix_casos_ubs_status (ubs_id, status),
  KEY ix_casos_gestante (gestante_id),
  CONSTRAINT fk_casos_gestante FOREIGN KEY (gestante_id) REFERENCES gestantes (id),
  CONSTRAINT fk_casos_ubs FOREIGN KEY (ubs_id) REFERENCES ubs (id),
  CONSTRAINT fk_casos_class_por FOREIGN KEY (classificacao_registrada_por) REFERENCES usuarios (id),
  CONSTRAINT fk_casos_aberto_por FOREIGN KEY (aberto_por) REFERENCES usuarios (id),
  CONSTRAINT fk_casos_encerrado_por FOREIGN KEY (encerrado_por) REFERENCES usuarios (id),
  CONSTRAINT fk_casos_adeq_por FOREIGN KEY (adequacao_confirmada_por) REFERENCES usuarios (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Exames da gestante: teste inicial e controles (RF07, RF17–RF21)
CREATE TABLE exames (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  caso_id             INT UNSIGNED NOT NULL,
  finalidade          ENUM('diagnostico','controle') NOT NULL,
  tipo                ENUM('teste_rapido_treponemico','fta_abs','tpha_tppa','vdrl','rpr') NOT NULL,
  resultado           ENUM('reagente','nao_reagente') NOT NULL,
  titulo_denominador  SMALLINT UNSIGNED NULL COMMENT 'nulo se ausente ou não treponêmico',
  laboratorio         VARCHAR(120) NULL,
  data_coleta         DATE NOT NULL,
  laudo_texto         TEXT NULL COMMENT 'laudo fictício colado pela profissional',
  origem              ENUM('manual','ia','regra') NOT NULL DEFAULT 'manual',
  confirmado_por      INT UNSIGNED NULL,
  confirmado_em       DATETIME NULL,
  status_registro     ENUM('ativo','retificado') NOT NULL DEFAULT 'ativo',
  retifica_id         INT UNSIGNED NULL,
  motivo_retificacao  VARCHAR(255) NULL,
  criado_em           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_exames_caso (caso_id, status_registro, data_coleta),
  CONSTRAINT fk_exames_caso FOREIGN KEY (caso_id) REFERENCES casos (id),
  CONSTRAINT fk_exames_conf FOREIGN KEY (confirmado_por) REFERENCES usuarios (id),
  CONSTRAINT fk_exames_retifica FOREIGN KEY (retifica_id) REFERENCES exames (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Esquemas terapêuticos (RF10, RF13)
CREATE TABLE esquemas (
  id                       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  caso_id                  INT UNSIGNED NOT NULL,
  numero                   TINYINT UNSIGNED NOT NULL,
  classificacao_no_inicio  ENUM('recente','tardia','pendente') NOT NULL,
  doses_previstas          TINYINT UNSIGNED NOT NULL,
  status                   ENUM('em_andamento','concluido','interrompido') NOT NULL DEFAULT 'em_andamento',
  motivo_interrupcao       ENUM('intervalo_excedido','retratamento','outro') NULL,
  motivo_texto             VARCHAR(255) NULL,
  interrompido_em          DATE NULL,
  iniciado_em              DATE NOT NULL,
  iniciado_por             INT UNSIGNED NULL,
  criado_em                DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_esquemas_caso_numero (caso_id, numero),
  CONSTRAINT fk_esquemas_caso FOREIGN KEY (caso_id) REFERENCES casos (id),
  CONSTRAINT fk_esquemas_por FOREIGN KEY (iniciado_por) REFERENCES usuarios (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE casos
  ADD CONSTRAINT fk_casos_esquema_valido FOREIGN KEY (esquema_valido_id) REFERENCES esquemas (id);

-- 7. Doses aplicadas (RF11, RF12)
CREATE TABLE doses (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  esquema_id          INT UNSIGNED NOT NULL,
  numero_dose         TINYINT UNSIGNED NOT NULL,
  data_aplicacao      DATE NOT NULL,
  medicamento         ENUM('benzilpenicilina_benzatina','outro') NOT NULL DEFAULT 'benzilpenicilina_benzatina',
  medicamento_outro   VARCHAR(120) NULL,
  dose_ui             INT UNSIGNED NULL COMMENT 'apenas registro; o sistema não prescreve',
  aplicacoes          TINYINT UNSIGNED NOT NULL DEFAULT 2,
  lote                VARCHAR(60) NULL,
  aplicado_por        VARCHAR(120) NULL,
  intervalo_dias      SMALLINT UNSIGNED NULL COMMENT 'dias desde a dose anterior do mesmo esquema',
  intervalo_alerta    ENUM('antecipada','ok','atraso','excedido') NULL,
  registrado_por      INT UNSIGNED NULL,
  status_registro     ENUM('ativo','retificado') NOT NULL DEFAULT 'ativo',
  retifica_id         INT UNSIGNED NULL,
  motivo_retificacao  VARCHAR(255) NULL,
  criado_em           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_doses_esquema (esquema_id, status_registro, numero_dose),
  CONSTRAINT fk_doses_esquema FOREIGN KEY (esquema_id) REFERENCES esquemas (id),
  CONSTRAINT fk_doses_por FOREIGN KEY (registrado_por) REFERENCES usuarios (id),
  CONSTRAINT fk_doses_retifica FOREIGN KEY (retifica_id) REFERENCES doses (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Parcerias, sem identificação (RF14–RF16)
CREATE TABLE parcerias (
  id                         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  caso_id                    INT UNSIGNED NOT NULL,
  rotulo                     VARCHAR(40) NOT NULL COMMENT 'Parceria 1, Parceria 2...',
  data_ultima_exposicao      DATE NULL,
  situacao                   ENUM('nao_abordada','abordagem_agendada','testada','em_tratamento','tratada','recusou','sem_contato','desconhecida') NOT NULL DEFAULT 'nao_abordada',
  autorizacao_comunicacao    ENUM('sim','nao','com_apoio_profissional','nao_informada') NOT NULL DEFAULT 'nao_informada',
  autorizacao_registrada_em  DATETIME NULL,
  observacao                 TEXT NULL,
  atualizado_em              DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_parcerias_caso (caso_id),
  CONSTRAINT fk_parcerias_caso FOREIGN KEY (caso_id) REFERENCES casos (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Testes da parceria, só inclusão
CREATE TABLE testes_parceria (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  parceria_id         INT UNSIGNED NOT NULL,
  tipo                ENUM('teste_rapido_treponemico','fta_abs','tpha_tppa','vdrl','rpr') NOT NULL,
  resultado           ENUM('reagente','nao_reagente') NOT NULL,
  titulo_denominador  SMALLINT UNSIGNED NULL,
  data_coleta         DATE NOT NULL,
  registrado_por      INT UNSIGNED NULL,
  criado_em           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status_registro     ENUM('ativo','retificado') NOT NULL DEFAULT 'ativo',
  retifica_id         INT UNSIGNED NULL,
  motivo_retificacao  VARCHAR(255) NULL,
  PRIMARY KEY (id),
  KEY ix_testes_parceria (parceria_id, status_registro),
  CONSTRAINT fk_testes_parceria FOREIGN KEY (parceria_id) REFERENCES parcerias (id),
  CONSTRAINT fk_testes_parceria_por FOREIGN KEY (registrado_por) REFERENCES usuarios (id),
  CONSTRAINT fk_testes_parceria_ret FOREIGN KEY (retifica_id) REFERENCES testes_parceria (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Tratamentos da parceria, só inclusão
CREATE TABLE tratamentos_parceria (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  parceria_id         INT UNSIGNED NOT NULL,
  tipo                ENUM('presuntivo','por_estagio') NOT NULL,
  data_inicio         DATE NOT NULL,
  doses_registradas   TINYINT UNSIGNED NOT NULL DEFAULT 1,
  concluido           TINYINT(1) NOT NULL DEFAULT 0,
  registrado_por      INT UNSIGNED NULL,
  criado_em           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status_registro     ENUM('ativo','retificado') NOT NULL DEFAULT 'ativo',
  retifica_id         INT UNSIGNED NULL,
  motivo_retificacao  VARCHAR(255) NULL,
  PRIMARY KEY (id),
  KEY ix_trat_parceria (parceria_id, status_registro),
  CONSTRAINT fk_trat_parceria FOREIGN KEY (parceria_id) REFERENCES parcerias (id),
  CONSTRAINT fk_trat_parceria_por FOREIGN KEY (registrado_por) REFERENCES usuarios (id),
  CONSTRAINT fk_trat_parceria_ret FOREIGN KEY (retifica_id) REFERENCES tratamentos_parceria (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Avaliações clínicas, só inclusão (RF22)
CREATE TABLE avaliacoes_clinicas (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  caso_id             INT UNSIGNED NOT NULL,
  data_avaliacao      DATE NOT NULL,
  situacao            ENUM('ausencia','persistencia','reaparecimento','surgimento','nao_avaliado') NOT NULL,
  observacao          TEXT NULL,
  registrado_por      INT UNSIGNED NULL,
  criado_em           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status_registro     ENUM('ativo','retificado') NOT NULL DEFAULT 'ativo',
  retifica_id         INT UNSIGNED NULL,
  motivo_retificacao  VARCHAR(255) NULL,
  PRIMARY KEY (id),
  KEY ix_aval_caso (caso_id, status_registro, data_avaliacao),
  CONSTRAINT fk_aval_caso FOREIGN KEY (caso_id) REFERENCES casos (id),
  CONSTRAINT fk_aval_por FOREIGN KEY (registrado_por) REFERENCES usuarios (id),
  CONSTRAINT fk_aval_retifica FOREIGN KEY (retifica_id) REFERENCES avaliacoes_clinicas (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Cicatriz sorológica, registro profissional (RF23, R13; P2)
CREATE TABLE cicatrizes_sorologicas (
  id                              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  caso_id                         INT UNSIGNED NOT NULL,
  tratamento_anterior_documentado TINYINT(1) NOT NULL,
  queda_previa_documentada        TINYINT(1) NOT NULL,
  reinfeccao_excluida             TINYINT(1) NOT NULL,
  justificativa                   TEXT NOT NULL,
  registrado_por                  INT UNSIGNED NULL,
  registrado_em                   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status_registro                 ENUM('ativo','retificado') NOT NULL DEFAULT 'ativo',
  retifica_id                     INT UNSIGNED NULL,
  PRIMARY KEY (id),
  KEY ix_cicatriz_caso (caso_id),
  CONSTRAINT fk_cicatriz_caso FOREIGN KEY (caso_id) REFERENCES casos (id),
  CONSTRAINT fk_cicatriz_por FOREIGN KEY (registrado_por) REFERENCES usuarios (id),
  CONSTRAINT fk_cicatriz_ret FOREIGN KEY (retifica_id) REFERENCES cicatrizes_sorologicas (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Alertas do radar (RF24–RF26, seção 6)
-- chave_aberta = 'caso:codigo:referencia' enquanto aberto; NULL quando fechado.
-- O índice único impede alertas abertos duplicados (o MySQL não tem índice parcial).
CREATE TABLE alertas (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  caso_id          INT UNSIGNED NOT NULL,
  ubs_id           INT UNSIGNED NOT NULL,
  codigo           ENUM('C1','C2','C3','O1','O2','O3','O4','O5','O6','O7','O8','O9') NOT NULL,
  categoria        ENUM('clinico','operacional') NOT NULL,
  prioridade       TINYINT UNSIGNED NOT NULL,
  referencia_tipo  VARCHAR(40) NOT NULL COMMENT 'exame, avaliacao, parceria, esquema, caso',
  referencia_id    INT UNSIGNED NOT NULL,
  mensagem         VARCHAR(255) NOT NULL,
  chave_aberta     VARCHAR(100) NULL,
  status           ENUM('aberto','em_avaliacao','resolvido','substituido','dispensado','encerrado_com_caso') NOT NULL DEFAULT 'aberto',
  gerado_em        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  fechado_em       DATETIME NULL,
  fechado_por      INT UNSIGNED NULL,
  desfecho         ENUM('novo_esquema_iniciado','acompanhamento_mantido','outro') NULL,
  justificativa    TEXT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_alertas_chave_aberta (chave_aberta),
  KEY ix_alertas_radar (ubs_id, status, prioridade),
  KEY ix_alertas_caso (caso_id, status),
  CONSTRAINT fk_alertas_caso FOREIGN KEY (caso_id) REFERENCES casos (id),
  CONSTRAINT fk_alertas_ubs FOREIGN KEY (ubs_id) REFERENCES ubs (id),
  CONSTRAINT fk_alertas_por FOREIGN KEY (fechado_por) REFERENCES usuarios (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Busca ativa (RF27, P2)
CREATE TABLE buscas_ativas (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  caso_id         INT UNSIGNED NOT NULL,
  data            DATE NOT NULL,
  meio            ENUM('telefone','visita','mensagem_equipe','outro') NOT NULL,
  resultado       VARCHAR(255) NOT NULL,
  registrado_por  INT UNSIGNED NULL,
  criado_em       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_buscas_caso (caso_id),
  CONSTRAINT fk_buscas_caso FOREIGN KEY (caso_id) REFERENCES casos (id),
  CONSTRAINT fk_buscas_por FOREIGN KEY (registrado_por) REFERENCES usuarios (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. Parâmetros das regras R e V (RF36)
CREATE TABLE parametros_clinicos (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  chave         VARCHAR(60) NOT NULL,
  valor         VARCHAR(60) NOT NULL,
  regra         VARCHAR(20) NOT NULL,
  descricao     VARCHAR(255) NOT NULL,
  fonte         VARCHAR(255) NOT NULL,
  validado_por  VARCHAR(120) NULL COMMENT 'revisão da autora; não é validação por equipe assistencial',
  validado_em   DATE NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_parametros_chave (chave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. Auditoria, só inclusão (RF35, RNF08)
CREATE TABLE auditoria (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario_id    INT UNSIGNED NULL,
  acao          VARCHAR(40) NOT NULL COMMENT 'criar, retificar, encerrar, login, acesso_negado...',
  tabela        VARCHAR(60) NULL,
  registro_id   INT UNSIGNED NULL,
  dados_antes   TEXT NULL COMMENT 'JSON',
  dados_depois  TEXT NULL COMMENT 'JSON',
  ip            VARCHAR(45) NULL,
  data_hora     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_auditoria_registro (tabela, registro_id),
  KEY ix_auditoria_usuario (usuario_id, data_hora)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
