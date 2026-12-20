<?php
// Testes da leitura de laudo com IA simulada: php tests/laudo_test.php
declare(strict_types=1);
require __DIR__ . '/../app/Services/LeitorLaudo.php';
use App\Services\LeitorLaudo as L;
$ok = 0; $falha = 0;
function t(string $n, mixed $v, mixed $e): void { global $ok, $falha;
    if ($v === $e) { $ok++; echo "OK    $n\n"; } else { $falha++; echo "FALHA $n: esperado " . var_export($e, true) . ", veio " . var_export($v, true) . "\n"; } }
$laudo = "LABORATÓRIO FICTÍCIO\nExame: VDRL\nResultado: REAGENTE\nTitulação: 1:16\nColeta: 05/12/2026";

L::$chamadaIa = fn ($t) => null;
$r = L::ler($laudo);
t('CA43 IA fora do ar: regra de reserva extrai os dados', [$r['origem'], $r['dados']['tipo'], $r['dados']['resultado'], $r['dados']['titulo'], $r['dados']['data']], ['regra', 'vdrl', 'reagente', 16, '2026-12-05']);

L::$chamadaIa = fn ($t) => '{"tipo":"vdrl","resultado":"reagente","titulo":12,"data":"2026-12-05"}';
$r = L::ler($laudo);
t('CA44 IA com titulação 1:12: resposta descartada, regra usada e aviso', [$r['origem'], $r['dados']['titulo'], $r['aviso'] !== null], ['regra', 16, true]);

L::$chamadaIa = fn ($t) => 'isso não é json';
t('CA44 JSON quebrado: regra usada', L::ler($laudo)['origem'], 'regra');

L::$chamadaIa = fn ($t) => '{"tipo":"vdrl","resultado":"reagente","titulo":16,"data":"2026-12-05"}';
$r = L::ler($laudo);
t('resposta válida da IA é aceita', [$r['origem'], $r['dados']['titulo']], ['ia', 16]);

L::$chamadaIa = fn ($t) => '{"tipo":"vdrl","resultado":"reagente","titulo":16,"data":"2099-01-01"}';
t('data futura invalida a resposta da IA', L::ler($laudo)['origem'], 'regra');

L::$chamadaIa = fn ($t) => null;
$r = L::ler("FTA-Abs: reagente. Coleta 01/12/2026");
t('CA46 laudo treponêmico gera aviso', str_contains((string) $r['aviso'], 'não serve para monitorar'), true);
t('não reagente reconhecido', L::regraReserva('VDRL: NÃO REAGENTE')['resultado'], 'nao_reagente');
t('RPR 1/32 reconhecido', [L::regraReserva('RPR reagente 1/32')['tipo'], L::regraReserva('RPR reagente 1/32')['titulo']], ['rpr', 32]);
echo "---- $ok ok, $falha falhas\n";
exit($falha > 0 ? 1 : 0);
