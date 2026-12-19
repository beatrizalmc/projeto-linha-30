#!/usr/bin/env bash
# Testes manuais automatizados com curl contra o servidor local (CA37–CA41 e básicos).
B=${B:-http://127.0.0.1:8080}
ok=0; falha=0
check() { if [ "$2" = "$3" ]; then echo "OK    $1"; ok=$((ok+1)); else echo "FALHA $1 (esperado $3, veio $2)"; falha=$((falha+1)); fi; }
token() { curl -s -c "$1" -b "$1" "$B/login" | grep -o 'name="_csrf" value="[^"]*"' | sed 's/.*value="//;s/"//'; }
token_pag() { curl -s -b "$1" -c "$1" "$B$2" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }
login() { local j=$1; rm -f "$j"; local t; t=$(token "$j"); curl -s -o /dev/null -w "%{http_code} %{redirect_url}" -c "$j" -b "$j" -d "_csrf=$t&email=$2&senha=$3" "$B/login"; }

# Login correto
r=$(login /tmp/ana.txt ana@linha30.demo 'Demo@2026'); check "login da enfermeira redireciona" "$r" "303 $B/"
check "enfermeira cai no radar" "$(curl -s -o /dev/null -w '%{redirect_url}' -b /tmp/ana.txt $B/)" "$B/radar"
pag=$(curl -s -b /tmp/ana.txt $B/radar)
check "radar conta 6 casos ativos da UBS" "$(echo "$pag" | grep -c '6 casos ativos')" "1"
check "radar não mostra gestante de outra UBS" "$(echo "$pag" | grep -c 'GST-0101')" "0"
check "página com dados não vai para cache" "$(curl -s -D - -o /dev/null -b /tmp/ana.txt $B/radar | grep -ci 'cache-control: no-store')" "1"
check "CSP presente" "$(curl -s -D - -o /dev/null $B/login | grep -ci 'content-security-policy')" "1"
check "ficha de caso da própria UBS abre" "$(curl -s -o /dev/null -w '%{http_code}' -b /tmp/ana.txt $B/casos/5)" "200"

# CA37: caso de outra UBS
conta() { mysql -uroot -N linha30 -e "SELECT COUNT(*) FROM auditoria WHERE acao='acesso_negado' AND tabela='casos' AND registro_id=8"; }
antes=$(conta)
check "CA37 caso de outra UBS responde 404" "$(curl -s -o /dev/null -w '%{http_code}' -b /tmp/ana.txt $B/casos/8)" "404"
check "CA37 acesso negado registrado na auditoria" "$(( $(conta) - antes ))" "1"

# CA38/CA42: perfis
login /tmp/cla.txt claudia@linha30.demo 'Demo@2026' >/dev/null
check "gestora cai no painel" "$(curl -s -o /dev/null -w '%{redirect_url}' -b /tmp/cla.txt $B/)" "$B/painel"
check "CA38 gestora não abre radar (403)" "$(curl -s -o /dev/null -w '%{http_code}' -b /tmp/cla.txt $B/radar)" "403"
check "CA38 gestora não abre ficha (403)" "$(curl -s -o /dev/null -w '%{http_code}' -b /tmp/cla.txt $B/casos/5)" "403"
painel=$(curl -s -b /tmp/cla.txt $B/painel)
check "CA42 painel sem nomes de gestantes" "$(echo "$painel" | grep -cE 'Joana|GST-')" "0"
check "enfermeira não abre painel (403)" "$(curl -s -o /dev/null -w '%{http_code}' -b /tmp/ana.txt $B/painel)" "403"

# CA39: CSRF
check "CA39 POST sem token CSRF recusado (419)" "$(curl -s -o /dev/null -w '%{http_code}' -b /tmp/ana.txt -X POST $B/sair)" "419"
check "CA39 POST com token falso recusado (419)" "$(curl -s -o /dev/null -w '%{http_code}' -b /tmp/ana.txt -d '_csrf=falso' $B/sair)" "419"
check "sem login, rota protegida vai para o login" "$(curl -s -o /dev/null -w '%{redirect_url}' $B/radar)" "$B/login"

# Logout com token válido
t=$(token_pag /tmp/ana.txt /radar)
curl -s -o /dev/null -b /tmp/ana.txt -c /tmp/ana.txt -d "_csrf=$t" $B/sair
check "depois de sair, radar volta ao login" "$(curl -s -o /dev/null -w '%{redirect_url}' -b /tmp/ana.txt $B/radar)" "$B/login"

# CA41: bloqueio após 5 senhas erradas
for i in 1 2 3 4 5; do login /tmp/x.txt bruno@linha30.demo errada >/dev/null; done
rm -f /tmp/x.txt; t=$(token /tmp/x.txt)
msg=$(curl -s -L -c /tmp/x.txt -b /tmp/x.txt -d "_csrf=$t&email=bruno@linha30.demo&senha=Demo@2026" $B/login | grep -o 'Acesso bloqueado[^<]*')
check "CA41 6ª tentativa bloqueada mesmo com a senha certa" "${msg:0:16}" "Acesso bloqueado"
mysql -uroot linha30 -e "UPDATE usuarios SET tentativas_login=0, janela_login_em=NULL, bloqueado_ate=NULL WHERE email='bruno@linha30.demo'"

# Mensagem genérica para e-mail inexistente
rm -f /tmp/y.txt; t=$(token /tmp/y.txt)
msg=$(curl -s -L -c /tmp/y.txt -b /tmp/y.txt -d "_csrf=$t&email=ninguem@x.demo&senha=abc" $B/login | grep -o 'E-mail ou senha incorretos')
check "e-mail inexistente recebe mensagem genérica" "$msg" "E-mail ou senha incorretos"

echo "---- $ok ok, $falha falhas"
