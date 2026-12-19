# Linha 30

Sistema web para equipes de UBS acompanharem gestantes com sífilis: esquemas e doses, exames de controle, parcerias e um radar diário de pendências.

> **Dados fictícios. Não substitui avaliação profissional.** O sistema organiza o cuidado; não diagnostica, não prescreve e não define conduta. As regras clínicas foram revisadas pela autora com base nos documentos oficiais do Ministério da Saúde (ver documento de requisitos).

## Estado atual (base)

- Login com bloqueio após 5 tentativas erradas em 15 min
- Sessão segura (HttpOnly, SameSite, novo ID no login, expira após 30 min sem uso)
- Token CSRF em todo formulário
- Autorização no servidor por perfil (enfermeira, gestora) e isolamento por UBS
- Auditoria só de inclusão (login, acesso negado, CSRF inválido, retificações)
- Cabeçalhos de segurança (CSP, bloqueio de iframe) e `no-store` em páginas com dados
- Layout desktop-first, responsivo até tablet e celular
- Telas base: login, radar (lista de casos), ficha (cabeçalho) e painel (contagem por UBS)

Próximos passos: tratamento e doses, alertas, exames com IA, encerramento e painel completo.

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

Testes de segurança via HTTP (com o servidor local no ar): `bash tests/http_smoke.sh`

## Publicar na HostGator (plano P)

1. **Banco:** cPanel › Bancos de dados MySQL › crie o banco e um usuário, e dê ao usuário acesso ao banco.
2. **Tabelas:** cPanel › phpMyAdmin › selecione o banco › Importar `database/schema.sql` e depois `database/seed.sql`.
3. **Arquivos:** no Gerenciador de Arquivos, envie `app/`, `config/` e `storage/` para a pasta da sua conta (ao lado de `public_html`, nunca dentro dela). Envie o conteúdo de `public_html/` para dentro de `public_html`.
4. **Configuração:** copie `config/config.example.php` para `config/config.php` e preencha o banco (`localhost`, nome do banco com o prefixo da conta, usuário e senha). Deixe `ambiente` como `producao`.
5. **PHP:** cPanel › Selecionar versão do PHP › 8.1 ou mais nova, com `pdo_mysql` ativo.
6. **HTTPS:** ative o SSL gratuito do domínio. O `.htaccess` já redireciona para HTTPS.
7. **Senha:** troque a senha dos usuários de teste antes de divulgar o link.

## Segurança e privacidade

Somente dados e laudos fictícios. O projeto adota princípios da LGPD como minimização e finalidade, mas não passou por avaliação de conformidade; o uso com dados reais exigiria avaliação específica antes.
