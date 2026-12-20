# Linha 30

Sistema web para equipes de UBS acompanharem gestantes com sífilis: esquemas e doses, exames de controle, parcerias e um radar diário de pendências.

> **Dados fictícios. Não substitui avaliação profissional.** O sistema organiza o cuidado; não diagnostica, não prescreve e não define conduta. As regras clínicas foram revisadas pela autora com base nos documentos oficiais do Ministério da Saúde (ver documento de requisitos).

## O que o sistema faz

- **Radar do dia:** lista, por prioridade, quem precisa de ação hoje: elevação de titulação, manifestação clínica, tratamento não iniciado, dose que vence hoje, dose atrasada, reinício indicado e parcerias pendentes.
- **Cadastro:** gestante, idade gestacional (DPP calculada) e teste inicial. Um único teste reagente basta para abrir o caso e iniciar o tratamento.
- **Tratamento:** esquemas e doses com controle de intervalo (7 dias; atraso no 8º e 9º; reinício indicado a partir do 10º). Dose antecipada só com confirmação; reinício só com confirmação profissional, preservando as doses anteriores.
- **Exames:** VDRL e RPR de controle com o valor de referência ao lado do resultado. Testes treponêmicos não são aceitos como controle.
- **Leitura de laudo com IA (Gemini):** extrai método, resultado, titulação e data de um laudo fictício; a resposta é validada no servidor e a profissional confere antes de salvar. Se a IA falhar, uma regra de reserva assume.
- **Parcerias e avaliação clínica:** situação e autorização de comunicação da parceria (o sistema nunca contata ninguém); histórico de avaliações sem sobrescrita.
- **Encerramento:** parto, transferência ou perda de seguimento, sempre como "Acompanhamento gestacional encerrado" (não é cura). No parto, o sistema calcula a adequação do tratamento e mostra os motivos; a profissional confirma ou ajusta com justificativa.
- **Segurança:** login com bloqueio após 5 tentativas, sessão que expira em 30 min, CSRF, permissões checadas no servidor, isolamento por UBS, auditoria e cabeçalhos de segurança.

Fora desta versão, por decisão de escopo: ciclo de vida formal dos alertas, retificação pela interface, seguimento pós-parto, painel com indicadores completos e as regras V01 (referência no nadir) e V08 (esquemas múltiplos), que dependem de validação clínica antes de uso.

## Estrutura

```
linha30/
├── app/            # código PHP (fica FORA de public_html)
├── config/         # config.php com senhas (FORA de public_html, fora do Git)
├── database/       # schema.sql e seed.sql
├── public_html/    # única pasta pública: index.php, .htaccess, assets
├── storage/        # log de erros
└── tests/          # testes
```

## Rodar localmente

Requisitos: PHP 8.1+ com `pdo_mysql`, MySQL 5.7+ ou MariaDB 10.3+.

```bash
mysql -u root -e "CREATE DATABASE linha30 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -u root linha30 < database/schema.sql
mysql -u root linha30 < database/seed.sql
cp config/config.example.php config/config.php   # preencha banco, usuário e senha
php -S 127.0.0.1:8080 -t public_html public_html/index.php
```

Abra http://127.0.0.1:8080 e entre com um usuário de teste (senha `Demo@2026`):

| E-mail | Perfil |
| --- | --- |
| ana@linha30.demo | Enfermeira, UBS Jardim das Flores |
| bruno@linha30.demo | Enfermeiro, UBS Vila Nova |
| claudia@linha30.demo | Gestora (só indicadores) |

Testes (90 no total):

```bash
php tests/regras_test.php         # regras clínicas: intervalos, titulação, adequação
php tests/laudo_test.php          # leitura de laudo com IA simulada e regra de reserva
bash tests/http_smoke.sh          # segurança (servidor local no ar)
bash tests/fluxo_test.sh          # fluxo da enfermeira (recarregue o seed antes)
bash tests/encerramento_test.sh   # laudo e encerramento (recarregue o seed antes)
```

## Publicar na HostGator (plano P)

1. **Banco:** cPanel › Bancos de dados MySQL › crie o banco e um usuário, e dê ao usuário acesso ao banco.
2. **Tabelas:** cPanel › phpMyAdmin › selecione o banco › Importar `database/schema.sql` e depois `database/seed.sql`.
3. **Arquivos:** no Gerenciador de Arquivos, envie `app/`, `config/` e `storage/` para a pasta da sua conta (ao lado de `public_html`, nunca dentro dela). Envie o conteúdo de `public_html/` para dentro de `public_html`.
4. **Configuração:** copie `config/config.example.php` para `config/config.php` e preencha o banco (`localhost`, nome do banco com o prefixo da conta, usuário e senha). Deixe `ambiente` como `producao`.
5. **PHP:** cPanel › Selecionar versão do PHP › 8.1 ou mais nova, com `pdo_mysql` ativo.
6. **HTTPS:** ative o SSL gratuito do domínio. O `.htaccess` já redireciona para HTTPS.
7. **IA:** em `config/config.php`, preencha `gemini.chave` e `gemini.modelo` (o nome exato aparece no Google AI Studio em "Get code"). Sem chave, a regra de reserva funciona sozinha.
8. **Senha:** troque a senha dos usuários de teste antes de divulgar o link.

Para atualizar uma instalação: substitua `app/` e o conteúdo de `public_html/`. Não reimporte os arquivos `.sql`.

## Segurança e privacidade

Somente dados e laudos fictícios. O projeto adota princípios da LGPD como minimização e finalidade, mas não passou por avaliação de conformidade; o uso com dados reais exigiria avaliação específica antes.
