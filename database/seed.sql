-- Linha 30 · dados fictícios de demonstração
-- Todas as pessoas, UBS, datas e laudos são fictícios.
-- As datas são relativas ao dia em que o script roda (@h = hoje),
-- para que os alertas do radar apareçam iguais no dia da demonstração.
--
-- Usuários de teste (troque a senha antes de publicar):
--   ana@linha30.demo     enfermeira, UBS Jardim das Flores
--   bruno@linha30.demo   enfermeiro, UBS Vila Nova (teste de isolamento)
--   claudia@linha30.demo gestora (só indicadores)
--   senha de todos: Demo@2026

SET NAMES utf8mb4;
SET @h = CURDATE();

INSERT INTO ubs (id, nome, bairro) VALUES
 (1, 'UBS Jardim das Flores', 'Jardim das Flores'),
 (2, 'UBS Vila Nova', 'Vila Nova'),
 (3, 'UBS Centro', 'Centro'),
 (4, 'UBS Morro Alto', 'Morro Alto'),
 (5, 'UBS São Pedro', 'São Pedro'),
 (6, 'UBS Lagoa Azul', 'Lagoa Azul');

INSERT INTO usuarios (id, nome, email, senha_hash, perfil, ubs_id) VALUES
 (1, 'Ana Lima', 'ana@linha30.demo', '$2y$10$duhdXFomfGiYdcjyn4Qakevl8BY0gXWUvtZdZXbBodozRanKVO4Ju', 'enfermeira', 1),
 (2, 'Bruno Costa', 'bruno@linha30.demo', '$2y$10$duhdXFomfGiYdcjyn4Qakevl8BY0gXWUvtZdZXbBodozRanKVO4Ju', 'enfermeira', 2),
 (3, 'Cláudia Reis', 'claudia@linha30.demo', '$2y$10$duhdXFomfGiYdcjyn4Qakevl8BY0gXWUvtZdZXbBodozRanKVO4Ju', 'gestora', NULL);

-- Gestantes. DPP = data em que a IG chega a 40 semanas.
INSERT INTO gestantes (id, ubs_id, identificador_ficticio, nome_ficticio, data_nascimento, telefone_ficticio,
  ig_ref_tipo, ig_ref_data, ig_ref_semanas, ig_ref_dias, dpp, data_parto, criado_por) VALUES
 (1, 1, 'GST-0001', 'Maria S.', '2002-03-14', '(00) 90000-0001', 'USG', DATE_SUB(@h, INTERVAL 28 DAY), 14, 0, DATE_ADD(@h, INTERVAL 154 DAY), NULL, 1),
 (2, 1, 'GST-0004', 'Lúcia M.', '1998-07-02', '(00) 90000-0004', 'DUM', DATE_SUB(@h, INTERVAL 154 DAY), 0, 0, DATE_ADD(@h, INTERVAL 126 DAY), NULL, 1),
 (3, 1, 'GST-0007', 'Bruna T.', '2004-11-20', '(00) 90000-0007', 'USG', DATE_SUB(@h, INTERVAL 7 DAY), 14, 0, DATE_ADD(@h, INTERVAL 175 DAY), NULL, 1),
 (4, 1, 'GST-0009', 'Carla P.', '1995-01-30', '(00) 90000-0009', 'DUM', DATE_SUB(@h, INTERVAL 210 DAY), 0, 0, DATE_ADD(@h, INTERVAL 70 DAY), NULL, 1),
 (5, 1, 'GST-0012', 'Joana R.', '2001-05-08', '(00) 90000-0012', 'USG', DATE_SUB(@h, INTERVAL 42 DAY), 20, 0, DATE_ADD(@h, INTERVAL 98 DAY), NULL, 1),
 (6, 1, 'GST-0015', 'Rita A.', '1999-09-12', '(00) 90000-0015', 'DUM', DATE_SUB(@h, INTERVAL 241 DAY), 0, 0, DATE_ADD(@h, INTERVAL 39 DAY), NULL, 1),
 (7, 1, 'GST-0020', 'Paula N.', '1997-12-01', '(00) 90000-0020', 'USG', DATE_SUB(@h, INTERVAL 150 DAY), 19, 2, DATE_SUB(@h, INTERVAL 5 DAY), DATE_SUB(@h, INTERVAL 10 DAY), 1),
 (8, 2, 'GST-0101', 'Sônia V.', '2000-04-17', '(00) 90000-0101', 'DUM', DATE_SUB(@h, INTERVAL 140 DAY), 0, 0, DATE_ADD(@h, INTERVAL 140 DAY), NULL, 2);

-- Casos
INSERT INTO casos (id, gestante_id, ubs_id, status, classificacao, classificacao_registrada_por, aberto_em, aberto_por,
  encerramento_tipo, encerrado_em, encerrado_por, adequacao_calculada, adequacao_motivos, adequacao_confirmada,
  adequacao_justificativa, adequacao_confirmada_por) VALUES
 (1, 1, 1, 'ativo', 'tardia',  1, DATE_SUB(@h, INTERVAL 9 DAY),  1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
 (2, 2, 1, 'ativo', 'recente', 1, DATE_SUB(@h, INTERVAL 42 DAY), 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
 (3, 3, 1, 'ativo', 'recente', 1, DATE_SUB(@h, INTERVAL 4 DAY),  1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
 (4, 4, 1, 'ativo', 'tardia',  1, DATE_SUB(@h, INTERVAL 19 DAY), 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
 (5, 5, 1, 'ativo', 'tardia',  1, DATE_SUB(@h, INTERVAL 42 DAY), 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
 (6, 6, 1, 'ativo', 'tardia',  1, DATE_SUB(@h, INTERVAL 1 DAY),  1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
 (7, 7, 1, 'encerrado', 'recente', 1, DATE_SUB(@h, INTERVAL 80 DAY), 1, 'parto', DATE_SUB(@h, INTERVAL 10 DAY), 1,
    'adequado', 'Todos os critérios cumpridos: benzilpenicilina benzatina; esquema completo; início 50 dias antes do parto; concluído antes do parto.',
    'adequado', 'Conferido com o registro das doses.', 1),
 (8, 8, 2, 'ativo', 'recente', 2, DATE_SUB(@h, INTERVAL 6 DAY), 2, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL);

-- Exames: teste inicial (diagnostico) e controles. Um único teste reagente basta para iniciar (R18).
INSERT INTO exames (id, caso_id, finalidade, tipo, resultado, titulo_denominador, laboratorio, data_coleta, laudo_texto, origem, confirmado_por, confirmado_em, status_registro, retifica_id, motivo_retificacao) VALUES
 (1,  1, 'diagnostico', 'teste_rapido_treponemico', 'reagente', NULL, 'UBS Jardim das Flores', DATE_SUB(@h, INTERVAL 9 DAY),  NULL, 'manual', 1, NOW(), 'ativo', NULL, NULL),
 (2,  2, 'diagnostico', 'teste_rapido_treponemico', 'reagente', NULL, 'UBS Jardim das Flores', DATE_SUB(@h, INTERVAL 42 DAY), NULL, 'manual', 1, NOW(), 'ativo', NULL, NULL),
 (3,  2, 'diagnostico', 'vdrl', 'reagente', 4, 'Laboratório Municipal', DATE_SUB(@h, INTERVAL 42 DAY), 'VDRL reagente 1:4 (laudo fictício)', 'manual', 1, NOW(), 'ativo', NULL, NULL),
 (4,  2, 'controle',    'vdrl', 'reagente', 2, 'Laboratório Municipal', DATE_SUB(@h, INTERVAL 36 DAY), 'VDRL reagente 1:2 (laudo fictício)', 'manual', 1, NOW(), 'ativo', NULL, NULL),
 (5,  3, 'diagnostico', 'teste_rapido_treponemico', 'reagente', NULL, 'UBS Jardim das Flores', DATE_SUB(@h, INTERVAL 4 DAY),  NULL, 'manual', 1, NOW(), 'ativo', NULL, NULL),
 (6,  4, 'diagnostico', 'teste_rapido_treponemico', 'reagente', NULL, 'UBS Jardim das Flores', DATE_SUB(@h, INTERVAL 19 DAY), NULL, 'manual', 1, NOW(), 'ativo', NULL, NULL),
 (7,  5, 'diagnostico', 'teste_rapido_treponemico', 'reagente', NULL, 'UBS Jardim das Flores', DATE_SUB(@h, INTERVAL 42 DAY), NULL, 'manual', 1, NOW(), 'ativo', NULL, NULL),
 (8,  5, 'diagnostico', 'vdrl', 'reagente', 16, 'Laboratório Municipal', DATE_SUB(@h, INTERVAL 42 DAY), 'VDRL reagente 1:16 (laudo fictício)', 'manual', 1, NOW(), 'ativo', NULL, NULL),
 (9,  5, 'controle',    'vdrl', 'reagente', 4,  'Laboratório Municipal', DATE_SUB(@h, INTERVAL 14 DAY), 'VDRL reagente 1:4 (laudo fictício, digitado errado)', 'manual', 1, NOW(), 'retificado', NULL, NULL),
 (10, 5, 'controle',    'vdrl', 'reagente', 8,  'Laboratório Municipal', DATE_SUB(@h, INTERVAL 14 DAY), 'VDRL reagente 1:8 (laudo fictício)', 'manual', 1, NOW(), 'ativo', 9, 'Erro de digitação na titulação'),
 (11, 5, 'controle',    'vdrl', 'reagente', 32, 'Laboratório Regional',  DATE_SUB(@h, INTERVAL 2 DAY),  'Resultado: VDRL REAGENTE, titulação 1:32. Material: soro. (laudo fictício)', 'ia', 1, NOW(), 'ativo', NULL, NULL),
 (12, 6, 'diagnostico', 'teste_rapido_treponemico', 'reagente', NULL, 'UBS Jardim das Flores', DATE_SUB(@h, INTERVAL 1 DAY),  NULL, 'manual', 1, NOW(), 'ativo', NULL, NULL),
 (13, 7, 'diagnostico', 'teste_rapido_treponemico', 'reagente', NULL, 'UBS Jardim das Flores', DATE_SUB(@h, INTERVAL 80 DAY), NULL, 'manual', 1, NOW(), 'ativo', NULL, NULL),
 (14, 7, 'diagnostico', 'vdrl', 'reagente', 8, 'Laboratório Municipal', DATE_SUB(@h, INTERVAL 80 DAY), 'VDRL reagente 1:8 (laudo fictício)', 'manual', 1, NOW(), 'ativo', NULL, NULL),
 (15, 8, 'diagnostico', 'teste_rapido_treponemico', 'reagente', NULL, 'UBS Vila Nova', DATE_SUB(@h, INTERVAL 6 DAY), NULL, 'manual', 2, NOW(), 'ativo', NULL, NULL);

-- Esquemas
INSERT INTO esquemas (id, caso_id, numero, classificacao_no_inicio, doses_previstas, status, motivo_interrupcao, motivo_texto, interrompido_em, iniciado_em, iniciado_por) VALUES
 (1, 1, 1, 'tardia',  3, 'em_andamento', NULL, NULL, NULL, DATE_SUB(@h, INTERVAL 8 DAY),  1),
 (2, 2, 1, 'recente', 1, 'concluido',    NULL, NULL, NULL, DATE_SUB(@h, INTERVAL 40 DAY), 1),
 (3, 3, 1, 'recente', 1, 'concluido',    NULL, NULL, NULL, DATE_SUB(@h, INTERVAL 3 DAY),  1),
 (4, 4, 1, 'tardia',  3, 'em_andamento', NULL, NULL, NULL, DATE_SUB(@h, INTERVAL 18 DAY), 1),
 (5, 5, 1, 'tardia',  3, 'interrompido', 'intervalo_excedido', '13 dias sem a 3ª dose', DATE_SUB(@h, INTERVAL 15 DAY), DATE_SUB(@h, INTERVAL 35 DAY), 1),
 (6, 5, 2, 'tardia',  3, 'em_andamento', NULL, NULL, NULL, DATE_SUB(@h, INTERVAL 14 DAY), 1),
 (7, 7, 1, 'recente', 1, 'concluido',    NULL, NULL, NULL, DATE_SUB(@h, INTERVAL 60 DAY), 1),
 (8, 8, 1, 'recente', 1, 'concluido',    NULL, NULL, NULL, DATE_SUB(@h, INTERVAL 5 DAY),  2);

UPDATE casos SET esquema_valido_id = 7 WHERE id = 7;

-- Doses (intervalo_dias = dias desde a dose anterior do mesmo esquema)
INSERT INTO doses (id, esquema_id, numero_dose, data_aplicacao, medicamento, dose_ui, aplicacoes, aplicado_por, intervalo_dias, intervalo_alerta, registrado_por) VALUES
 (1,  1, 1, DATE_SUB(@h, INTERVAL 8 DAY),  'benzilpenicilina_benzatina', 2400000, 2, 'Ana Lima', NULL, NULL, 1),
 (2,  2, 1, DATE_SUB(@h, INTERVAL 40 DAY), 'benzilpenicilina_benzatina', 2400000, 2, 'Ana Lima', NULL, NULL, 1),
 (3,  3, 1, DATE_SUB(@h, INTERVAL 3 DAY),  'benzilpenicilina_benzatina', 2400000, 2, 'Ana Lima', NULL, NULL, 1),
 (4,  4, 1, DATE_SUB(@h, INTERVAL 18 DAY), 'benzilpenicilina_benzatina', 2400000, 2, 'Ana Lima', NULL, NULL, 1),
 (5,  4, 2, DATE_SUB(@h, INTERVAL 11 DAY), 'benzilpenicilina_benzatina', 2400000, 2, 'Ana Lima', 7, 'ok', 1),
 (6,  5, 1, DATE_SUB(@h, INTERVAL 35 DAY), 'benzilpenicilina_benzatina', 2400000, 2, 'Ana Lima', NULL, NULL, 1),
 (7,  5, 2, DATE_SUB(@h, INTERVAL 28 DAY), 'benzilpenicilina_benzatina', 2400000, 2, 'Ana Lima', 7, 'ok', 1),
 (8,  6, 1, DATE_SUB(@h, INTERVAL 14 DAY), 'benzilpenicilina_benzatina', 2400000, 2, 'Ana Lima', NULL, NULL, 1),
 (9,  6, 2, DATE_SUB(@h, INTERVAL 7 DAY),  'benzilpenicilina_benzatina', 2400000, 2, 'Ana Lima', 7, 'ok', 1),
 (10, 7, 1, DATE_SUB(@h, INTERVAL 60 DAY), 'benzilpenicilina_benzatina', 2400000, 2, 'Ana Lima', NULL, NULL, 1),
 (11, 8, 1, DATE_SUB(@h, INTERVAL 5 DAY),  'benzilpenicilina_benzatina', 2400000, 2, 'Bruno Costa', NULL, NULL, 2);

-- Parcerias (só rótulo, sem identificação)
INSERT INTO parcerias (id, caso_id, rotulo, data_ultima_exposicao, situacao, autorizacao_comunicacao, autorizacao_registrada_em, observacao) VALUES
 (1, 5, 'Parceria 1', DATE_SUB(@h, INTERVAL 60 DAY), 'tratada',      'com_apoio_profissional', NOW(), NULL),
 (2, 5, 'Parceria 2', DATE_SUB(@h, INTERVAL 20 DAY), 'sem_contato',  'nao',                    NOW(), 'Gestante não autorizou a comunicação.'),
 (3, 3, 'Parceria 1', DATE_SUB(@h, INTERVAL 10 DAY), 'nao_abordada', 'nao_informada',          NULL,  NULL),
 (4, 2, 'Parceria 1', DATE_SUB(@h, INTERVAL 50 DAY), 'tratada',      'sim',                    NOW(), NULL),
 (5, 7, 'Parceria 1', DATE_SUB(@h, INTERVAL 85 DAY), 'tratada',      'sim',                    NOW(), NULL);

INSERT INTO testes_parceria (id, parceria_id, tipo, resultado, titulo_denominador, data_coleta, registrado_por) VALUES
 (1, 1, 'teste_rapido_treponemico', 'nao_reagente', NULL, DATE_SUB(@h, INTERVAL 38 DAY), 1),
 (2, 4, 'teste_rapido_treponemico', 'nao_reagente', NULL, DATE_SUB(@h, INTERVAL 40 DAY), 1),
 (3, 5, 'teste_rapido_treponemico', 'nao_reagente', NULL, DATE_SUB(@h, INTERVAL 75 DAY), 1);

INSERT INTO tratamentos_parceria (id, parceria_id, tipo, data_inicio, doses_registradas, concluido, registrado_por) VALUES
 (1, 1, 'presuntivo', DATE_SUB(@h, INTERVAL 38 DAY), 1, 1, 1),
 (2, 4, 'presuntivo', DATE_SUB(@h, INTERVAL 40 DAY), 1, 1, 1),
 (3, 5, 'presuntivo', DATE_SUB(@h, INTERVAL 75 DAY), 1, 1, 1);

-- Avaliações clínicas (histórico, sem sobrescrita)
INSERT INTO avaliacoes_clinicas (id, caso_id, data_avaliacao, situacao, observacao, registrado_por) VALUES
 (1, 5, DATE_SUB(@h, INTERVAL 42 DAY), 'surgimento',   'Lesão descrita na consulta (registro fictício).', 1),
 (2, 5, DATE_SUB(@h, INTERVAL 14 DAY), 'ausencia',     NULL, 1),
 (3, 5, DATE_SUB(@h, INTERVAL 2 DAY),  'nao_avaliado', 'Consulta sem exame físico.', 1),
 (4, 2, DATE_SUB(@h, INTERVAL 40 DAY), 'surgimento',   'Registro fictício.', 1),
 (5, 2, DATE_SUB(@h, INTERVAL 2 DAY),  'persistencia', 'Registro fictício.', 1);

-- Parâmetros (regras R revisadas pela autora; regras V são decisões do MVP)
INSERT INTO parametros_clinicos (chave, valor, regra, descricao, fonte, validado_por, validado_em) VALUES
 ('doses_recente',              '1',  'R01', 'Doses previstas sugeridas para sífilis recente', 'PCDT-TV vigente; NT 14/2023', 'Revisão da autora', @h),
 ('doses_tardia',               '3',  'R01', 'Doses previstas sugeridas para sífilis tardia ou de duração ignorada', 'PCDT-TV vigente; NT 14/2023', 'Revisão da autora', @h),
 ('intervalo_ideal_dias',       '7',  'R03', 'Intervalo ideal entre doses; abaixo disso é antecipação', 'NT 14/2023', 'Revisão da autora', @h),
 ('intervalo_max_dias',         '9',  'R03', 'Último dia aceitável para a próxima dose', 'NT 14/2023', 'Revisão da autora', @h),
 ('reinicio_a_partir_dias',     '10', 'R03', 'A partir deste dia, reinício indicado', 'NT 14/2023', 'Revisão da autora', @h),
 ('antecedencia_parto_dias',    '30', 'R04', 'Antecedência mínima do início em relação à data efetiva do parto', 'NT 14/2023; PCDT-TV vigente', 'Revisão da autora', @h),
 ('diluicoes_alerta',           '2',  'R10', 'Elevação mínima, em diluições, para o alerta C1 (fator 4)', 'PCDT-TV vigente', 'Revisão da autora', @h),
 ('exame_controle_limite_dias', '35', 'V07', 'Lembrete operacional do MVP; não é prazo clínico oficial', 'Decisão de produto', 'Revisão da autora', @h),
 ('lembrete_inicio_dias',       '14', 'V10', 'Antecedência do lembrete antes de DPP menos 30 dias', 'Decisão de produto', 'Revisão da autora', @h),
 ('sessao_inatividade_min',     '30', 'RNF04', 'Expiração da sessão por inatividade', 'Requisito de segurança', NULL, NULL),
 ('login_max_tentativas',       '5',  'RNF04', 'Tentativas erradas antes do bloqueio', 'Requisito de segurança', NULL, NULL),
 ('login_janela_min',           '15', 'RNF04', 'Janela de contagem das tentativas', 'Requisito de segurança', NULL, NULL),
 ('ia_timeout_s',               '10', 'RNF09', 'Tempo máximo de espera pela IA', 'Requisito técnico', NULL, NULL);

-- Auditoria da retificação de exemplo
INSERT INTO auditoria (usuario_id, acao, tabela, registro_id, dados_antes, dados_depois, ip) VALUES
 (1, 'retificar', 'exames', 10, '{"id":9,"titulo_denominador":4}', '{"id":10,"titulo_denominador":8,"motivo":"Erro de digitação na titulação"}', '127.0.0.1');
