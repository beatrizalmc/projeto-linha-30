#!/usr/bin/env bash
# Leitura de laudo (sem chave local = regra de reserva) e encerramento (servidor local no ar, seed recém-carregado).
B=${B:-http://127.0.0.1:8080}; J=/tmp/enc.txt; ok=0; falha=0
check() { if [ "$2" = "$3" ]; then echo "OK    $1"; ok=$((ok+1)); else echo "FALHA $1 (esperado '$3', veio '$2')"; falha=$((falha+1)); fi; }
tok() { curl -s -b $J -c $J "$B$1" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }
post() { curl -s -o /dev/null -b $J -c $J --data-urlencode "_csrf=$T" "${@:2}" "$B$1"; }
q() { mysql -uroot -N --default-character-set=utf8mb4 linha30 -e "$1"; }
rm -f $J; T=$(tok /login); curl -s -o /dev/null -b $J -c $J --data "_csrf=$T&email=ana@linha30.demo&senha=Demo@2026" $B/login; T=$(tok /radar)
H=$(date +%F)

post /casos/2/laudo --data-urlencode "laudo=Exame: VDRL
Resultado: REAGENTE  Titulação 1:4
Coleta: $(date +%d/%m/%Y)"
f=$(curl -s -b $J $B/casos/2)
check "laudo lido pela regra de reserva e nada gravado" "$(echo "$f" | grep -q 'pela regra de reserva' && echo sim)-$(q "SELECT COUNT(*) FROM exames WHERE caso_id=2")" "sim-3"
check "formulário vem preenchido com 1:4" "$(echo "$f" | grep -c 'name="titulo" min="1" max="2048" value="4"')" "1"
post /casos/2/exames --data "tipo=vdrl&resultado=reagente&titulo=4&data_coleta=$H&usar_laudo=1"
check "CA45 só grava após confirmar; origem e texto guardados" "$(q "SELECT CONCAT(origem,'|',laudo_texto LIKE '%Titulação 1:4%') FROM exames WHERE caso_id=2 ORDER BY id DESC LIMIT 1")" "regra|1"
check "leitura sai da tela depois de salvar" "$(curl -s -b $J $B/casos/2 | grep -c 'pela regra de reserva')" "0"

post /casos/2/encerramento --data "tipo=parto&data=$H&confirmacao=inadequado"
check "resultado diferente do cálculo exige justificativa" "$(q "SELECT status FROM casos WHERE id=2")" "ativo"
post /casos/2/encerramento --data "tipo=parto&data=$H&confirmacao=calculo"
check "CA20 recente, dose 40 dias antes do parto: adequado" "$(q "SELECT CONCAT(status,'|',encerramento_tipo,'|',adequacao_calculada,'|',adequacao_confirmada) FROM casos WHERE id=2")" "encerrado|parto|adequado|adequado"
check "data efetiva do parto gravada na gestante" "$(q "SELECT data_parto FROM gestantes WHERE id=2")" "$H"
post /casos/5/encerramento --data "tipo=parto&data=$H&confirmacao=calculo"
check "CA09 dois esquemas: indeterminado com motivo" "$(q "SELECT CONCAT(adequacao_calculada,'|',adequacao_motivos) FROM casos WHERE id=5")" "indeterminado|esquemas múltiplos exigem análise profissional"
post /casos/3/encerramento --data "tipo=transferencia&data=$H"
check "transferência sem destino é recusada" "$(q "SELECT status FROM casos WHERE id=3")" "ativo"
post /casos/3/encerramento --data "tipo=transferencia&data=$H&detalhe=UBS de outro município"
check "CA49 transferência: não aplicável" "$(q "SELECT adequacao_confirmada FROM casos WHERE id=3")" "nao_aplicavel"
r=$(curl -s -b $J $B/radar)
check "casos encerrados saem do radar" "$(echo "$r" | grep -cE 'GST-0004|GST-0012|GST-0007')" "0"
f=$(curl -s -b $J $B/casos/5)
check "ficha encerrada mostra o rótulo e fica só leitura" "$(echo "$f" | grep -c 'Acompanhamento gestacional encerrado ·')-$(echo "$f" | grep -c 'Registrar dose')" "1-0"
check "POST em caso encerrado é recusado (409)" "$(curl -s -o /dev/null -w '%{http_code}' -b $J -c $J --data "_csrf=$T&data_avaliacao=$H&situacao=ausencia" $B/casos/5/avaliacoes)" "409"
echo "---- $ok ok, $falha falhas"
