<?php
// Testes das regras clínicas: php tests/regras_test.php
declare(strict_types=1);
require __DIR__ . '/../app/Services/Regras.php';
use App\Services\Regras as R;

$ok = 0; $falha = 0;
function t(string $nome, mixed $veio, mixed $esperado): void {
    global $ok, $falha;
    if ($veio === $esperado) { $ok++; echo "OK    $nome\n"; }
    else { $falha++; echo "FALHA $nome: esperado " . var_export($esperado, true) . ", veio " . var_export($veio, true) . "\n"; }
}
$cod = fn ($r) => $r['codigo'] ?? null;

// CA01–CA06: última dose em 01/12
t('CA01 6 dias é antecipada', R::intervaloAlerta(6), 'antecipada');
t('CA02 7º dia: dose vence hoje (O4)', $cod(R::situacaoProximaDose('2026-12-01', '2026-12-08', 1, 3)), 'O4');
t('CA03 8º dia: atrasada (O2)', $cod(R::situacaoProximaDose('2026-12-01', '2026-12-09', 1, 3)), 'O2');
t('CA04 9º dia: continua atrasada (O2)', $cod(R::situacaoProximaDose('2026-12-01', '2026-12-10', 1, 3)), 'O2');
t('CA05 10º dia: reinício indicado (O1)', $cod(R::situacaoProximaDose('2026-12-01', '2026-12-11', 1, 3)), 'O1');
t('CA06 conta da data efetiva (aplicada 09/12, hoje 16/12)', $cod(R::situacaoProximaDose('2026-12-09', '2026-12-16', 1, 3)), 'O4');
t('antes do 7º dia não há pendência', R::situacaoProximaDose('2026-12-01', '2026-12-05', 1, 3), null);
t('esquema completo não gera pendência', R::situacaoProximaDose('2026-12-01', '2026-12-20', 3, 3), null);
t('intervalo 7 = ok; 8 e 9 = atraso; 10 = excedido', [R::intervaloAlerta(7), R::intervaloAlerta(8), R::intervaloAlerta(9), R::intervaloAlerta(10)], ['ok', 'atraso', 'atraso', 'excedido']);

$e = fn ($tipo, $t, $d, $res = 'reagente') => ['tipo' => $tipo, 'resultado' => $res, 'titulo_denominador' => $t, 'data_coleta' => $d];
t('CA10 1:32, 1:8, 1:32: alerta', R::elevacaoTitulacao([$e('vdrl', 32, '2026-10-01'), $e('vdrl', 8, '2026-11-01'), $e('vdrl', 32, '2026-12-01')])['atual'] ?? null, 32);
t('CA11 aumento gradual não alerta na versão 1', R::elevacaoTitulacao([$e('vdrl', 8, '2026-10-01'), $e('vdrl', 16, '2026-11-01'), $e('vdrl', 32, '2026-12-01')]), null);
t('CA12 uma diluição não alerta', R::elevacaoTitulacao([$e('vdrl', 16, '2026-11-01'), $e('vdrl', 32, '2026-12-01')]), null);
t('CA13 VDRL e RPR não se comparam', R::elevacaoTitulacao([$e('vdrl', 8, '2026-11-01'), $e('rpr', 32, '2026-12-01')]), null);
t('CA14 ordem de cadastro trocada', R::elevacaoTitulacao([$e('vdrl', 32, '2026-12-01'), $e('vdrl', 8, '2026-11-01')])['atual'] ?? null, 32);
t('CA15 reagente sem título fica fora', R::elevacaoTitulacao([$e('vdrl', 8, '2026-11-01'), $e('vdrl', null, '2026-12-01')]), null);
t('treponêmico nunca entra na comparação', R::elevacaoTitulacao([$e('teste_rapido_treponemico', null, '2026-11-01'), $e('fta_abs', null, '2026-12-01')]), null);


// Adequação (parto em 30/03/2027; demais critérios atendidos, salvo indicação)
$P = '2027-03-30';
$b = fn (string $d, string $m = 'benzilpenicilina_benzatina') => ['data_aplicacao' => $d, 'medicamento' => $m];
$A = fn (array $doses, string $c = 'tardia', ?string $p = '2027-03-30', bool $ind = false, int $esq = 1) =>
    R::adequacao(array_fill(0, $esq, ['doses' => $doses]), $p, $c, $ind)['resultado'];
t('CA20 recente, 1 dose 44 dias antes: adequado', $A([$b('2027-02-14')], 'recente'), 'adequado');
t('CA21 tardia, 3 doses começando 30 dias antes: adequado', $A([$b('2027-02-28'), $b('2027-03-07'), $b('2027-03-14')]), 'adequado');
t('CA22 início 20 dias antes: inadequado', $A([$b('2027-03-10')], 'recente'), 'inadequado');
t('CA23 tardia com só 2 doses: inadequado', $A([$b('2027-02-18'), $b('2027-02-25')]), 'inadequado');
t('CA24 intervalo de 10 dias: inadequado', $A([$b('2027-02-14'), $b('2027-02-21'), $b('2027-03-03')]), 'inadequado');
t('CA25 classificação pendente: indeterminado', $A([$b('2027-02-14')], 'pendente'), 'indeterminado');
t('CA25 sem data do parto: indeterminado', $A([$b('2027-02-14')], 'recente', null), 'indeterminado');
t('CA27 início na 32ª semana, 45 dias antes, completo: adequado', $A([$b('2027-02-13'), $b('2027-02-20'), $b('2027-02-27')]), 'adequado');
t('CA28 medicamento outro: inadequado', $A([$b('2027-02-14', 'outro')], 'recente'), 'inadequado');
t('CA29 avaliação individualizada: indeterminado', $A([$b('2027-02-14')], 'recente', $P, true), 'indeterminado');
t('CA30 intervalo de 6 dias: inadequado', $A([$b('2027-02-14'), $b('2027-02-20'), $b('2027-02-27')]), 'inadequado');
t('CA09 (V08 fora) dois esquemas: indeterminado', $A([$b('2027-02-14')], 'recente', $P, false, 2), 'indeterminado');
t('dose no dia do parto: não concluído antes', $A([$b('2027-03-30')], 'recente'), 'inadequado');
t('motivo listado', R::adequacao([['doses' => [$b('2027-03-10')]]], $P, 'recente', false)['motivos'][0], 'início com menos de 30 dias de antecedência do parto');

echo "---- $ok ok, $falha falhas\n";
exit($falha > 0 ? 1 : 0);
