#!/usr/bin/env bash
# Fluxo da enfermeira: cadastro, esquema, doses, exames, parceria e avaliação (servidor local no ar).
B=${B:-http://127.0.0.1:8080}; J=/tmp/fluxo.txt; ok=0; falha=0
check() { if [ "$2" = "$3" ]; then echo "OK    $1"; ok=$((ok+1)); else echo "FALHA $1 (esperado '$3', veio '$2')"; falha=$((falha+1)); fi; }
tok() { curl -s -b $J -c $J "$B$1" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }
post() { curl -s -o /dev/null -w '%{redirect_url}' -b $J -c $J --data "_csrf=$T&$2" "$B$1"; }
msg() { curl -s -b $J -c $J "$B$1" | grep -oE 'class="mensagem (ok|erro)"[^>]*>[^<]*' | head -1 | sed 's/.*>//'; }
rm -f $J; T=$(tok /login); curl -s -o /dev/null -b $J -c $J --data "_csrf=$T&email=ana@linha30.demo&senha=Demo@2026" $B/login
T=$(tok /gestantes/nova)
H=$(date +%F); D8=$(date -d '-8 days' +%F); D3=$(date -d '-3 days' +%F); D100=$(date -d '-100 days' +%F)

r=$(post /gestantes "nome=Teste Fluxo&data_nascimento=2000-01-01&ig_ref_tipo=DUM&ig_ref_data=$D100&teste_tipo=teste_rapido_treponemico&teste_data=$H&classificacao=tardia")
C=$(echo "$r" | grep -oE 'casos/[0-9]+' | cut -d/ -f2)
check "CA50 caso aberto com um único teste reagente" "${C:+sim}" "sim"
check "radar mostra tratamento não iniciado" "$(curl -s -b $J $B/radar | grep -c 'Tratamento não iniciado')" "2"
post /casos/$C/esquemas "doses_previstas=3" >/dev/null
check "CA50 esquema iniciado no mesmo atendimento" "$(msg /casos/$C)" "Esquema 1 iniciado com 3 dose(s) prevista(s)."
post /casos/$C/doses "data_aplicacao=$D8&medicamento=benzilpenicilina_benzatina&aplicacoes=2" >/dev/null
check "1ª dose registrada" "$(msg /casos/$C)" "1ª dose registrada."
check "CA03 8º dia aparece como atrasada no radar" "$(curl -s -b $J $B/radar | grep -c 'Dose atrasada')" "2"
post /casos/$C/doses "data_aplicacao=$D3&medicamento=benzilpenicilina_benzatina&aplicacoes=2" >/dev/null
check "CA01 intervalo de 5 dias pede confirmação" "$(msg /casos/$C | cut -c1-24)" "Intervalo de 5 dias, men"
check "dose antecipada não foi gravada sem confirmação" "$(mysql -uroot -N linha30 -e "SELECT COUNT(*) FROM doses d JOIN esquemas e ON e.id=d.esquema_id WHERE e.caso_id=$C")" "1"
post /casos/$C/doses "data_aplicacao=$H&medicamento=benzilpenicilina_benzatina&aplicacoes=2" >/dev/null
check "dose com 8 dias de intervalo registrada como atraso" "$(mysql -uroot -N linha30 -e "SELECT intervalo_alerta FROM doses d JOIN esquemas e ON e.id=d.esquema_id WHERE e.caso_id=$C AND numero_dose=2")" "atraso"
post /casos/$C/reinicio "motivo=intervalo_excedido&doses_previstas=3" >/dev/null
check "CA08 sem confirmação não reinicia" "$(mysql -uroot -N linha30 -e "SELECT COUNT(*) FROM esquemas WHERE caso_id=$C")" "1"
post /casos/$C/reinicio "motivo=intervalo_excedido&doses_previstas=3&confirmar=1" >/dev/null; msg /casos/$C >/dev/null
check "CA07 reinício: esquema 1 interrompido, 2 em andamento" "$(mysql -uroot -N linha30 -e "SELECT GROUP_CONCAT(status ORDER BY numero) FROM esquemas WHERE caso_id=$C")" "interrompido,em_andamento"
check "CA07 doses do esquema interrompido preservadas" "$(mysql -uroot -N linha30 -e "SELECT COUNT(*) FROM doses d JOIN esquemas e ON e.id=d.esquema_id WHERE e.caso_id=$C AND e.numero=1")" "2"
post /casos/$C/exames "tipo=teste_rapido_treponemico&resultado=reagente&data_coleta=$H" >/dev/null
check "CA18 treponêmico recusado como controle" "$(msg /casos/$C | grep -c 'Testes treponêmicos podem continuar')" "1"
post /casos/$C/exames "tipo=vdrl&resultado=reagente&titulo=8&data_coleta=$D3&laboratorio=Municipal" >/dev/null
post /casos/$C/exames "tipo=vdrl&resultado=reagente&titulo=32&data_coleta=$H&laboratorio=Regional" >/dev/null
f=$(curl -s -b $J $B/casos/$C)
check "CA10 elevação 1:8 → 1:32 aparece na ficha" "$(echo "$f" | grep -c 'Elevação de titulação')" "1"
check "valor de referência ao lado do resultado" "$(echo "$f" | grep -c '<td>Não reagente</td>')" "3"
post /casos/$C/exames "tipo=vdrl&resultado=reagente&titulo=12&data_coleta=$H" >/dev/null
check "titulação inválida (1:12) recusada" "$(msg /casos/$C | grep -c 'Titulação inválida')" "1"
post /casos/$C/parcerias "situacao=recusou&autorizacao=nao" >/dev/null
check "parceria que recusou gera pendência de avaliação" "$(curl -s -b $J $B/radar | grep -c 'Avaliar situação da parceria')" "2"
P=$(mysql -uroot -N linha30 -e "SELECT id FROM parcerias WHERE caso_id=$C")
post /casos/$C/parcerias/$P "situacao=tratada&autorizacao=com_apoio_profissional" >/dev/null
check "mudança da parceria fica na auditoria com antes e depois" "$(mysql -uroot -N linha30 -e "SELECT dados_antes LIKE '%recusou%' AND dados_depois LIKE '%tratada%' FROM auditoria WHERE tabela='parcerias' AND registro_id=$P AND acao='atualizar'")" "1"
post /casos/$C/avaliacoes "data_avaliacao=$H&situacao=ausencia" >/dev/null
post /casos/$C/avaliacoes "data_avaliacao=$H&situacao=persistencia&observacao=teste" >/dev/null
check "CA34 persistência gera alerta clínico; histórico mantém as duas" "$(curl -s -b $J $B/radar | grep -c 'Manifestação clínica')-$(mysql -uroot -N linha30 -e "SELECT COUNT(*) FROM avaliacoes_clinicas WHERE caso_id=$C")" "2-2"
check "caso de outra UBS: POST recusado com 404" "$(curl -s -o /dev/null -w '%{http_code}' -b $J -c $J --data "_csrf=$T&tipo=vdrl&resultado=reagente&titulo=8&data_coleta=$H" $B/casos/8/exames)" "404"
echo "---- $ok ok, $falha falhas"
