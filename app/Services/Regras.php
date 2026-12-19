<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Regras clínicas puras, sem banco, para poderem ser testadas (seção 5 do documento).
 * O sistema só sinaliza; quem decide a conduta é a profissional.
 */
final class Regras
{
    /** Valor de referência exibido ao lado de cada resultado. */
    public const REFERENCIA = [
        'vdrl' => 'Não reagente',
        'rpr' => 'Não reagente',
        'teste_rapido_treponemico' => 'Não reagente',
        'fta_abs' => 'Não reagente',
        'tpha_tppa' => 'Não reagente',
    ];

    public const NOME_TESTE = [
        'vdrl' => 'VDRL',
        'rpr' => 'RPR',
        'teste_rapido_treponemico' => 'Teste rápido treponêmico',
        'fta_abs' => 'FTA-Abs',
        'tpha_tppa' => 'TPHA/TPPA',
    ];

    public const NAO_TREPONEMICOS = ['vdrl', 'rpr'];

    public static function dias(string $de, string $ate): int
    {
        return (int) round((strtotime($ate) - strtotime($de)) / 86400);
    }

    /** R03: classifica o intervalo entre duas doses do mesmo esquema. */
    public static function intervaloAlerta(int $dias): string
    {
        return match (true) {
            $dias < 7 => 'antecipada',
            $dias === 7 => 'ok',
            $dias <= 9 => 'atraso',
            default => 'excedido',
        };
    }

    /**
     * R03: situação da próxima dose, contada da data EFETIVA da última dose.
     * Retorna null quando o esquema está completo ou a próxima dose ainda não venceu.
     *
     * @return array{codigo:string, dias:int}|null
     */
    public static function situacaoProximaDose(string $ultimaDose, string $hoje, int $aplicadas, int $previstas): ?array
    {
        if ($aplicadas >= $previstas) {
            return null;
        }
        $d = self::dias($ultimaDose, $hoje);
        $codigo = match (true) {
            $d < 7 => null,
            $d === 7 => 'O4',  // vence hoje
            $d <= 9 => 'O2',   // atrasada
            default => 'O1',   // reinício indicado
        };
        return $codigo === null ? null : ['codigo' => $codigo, 'dias' => $d];
    }

    /**
     * R10 (versão 1): compara o exame mais recente com o anterior do MESMO método
     * (VDRL com VDRL, RPR com RPR). Alerta quando sobe 2 diluições ou mais (fator 4).
     * Exames ordenados pela data da coleta, não pela ordem de cadastro.
     *
     * @param list<array{tipo:string, resultado:string, titulo_denominador:?int, data_coleta:string}> $exames
     * @return array{tipo:string, anterior:int, atual:int, data:string}|null
     */
    public static function elevacaoTitulacao(array $exames): ?array
    {
        $series = [];
        foreach ($exames as $e) {
            if (!in_array($e['tipo'], self::NAO_TREPONEMICOS, true)
                || $e['resultado'] !== 'reagente' || empty($e['titulo_denominador'])) {
                continue;
            }
            $series[$e['tipo']][] = $e;
        }
        $achado = null;
        foreach ($series as $tipo => $lista) {
            usort($lista, static fn ($a, $b) => strcmp($a['data_coleta'], $b['data_coleta']));
            $n = count($lista);
            if ($n < 2) {
                continue;
            }
            $atual = (int) $lista[$n - 1]['titulo_denominador'];
            $anterior = (int) $lista[$n - 2]['titulo_denominador'];
            if ($atual >= 4 * $anterior) {
                $achado = ['tipo' => $tipo, 'anterior' => $anterior, 'atual' => $atual, 'data' => $lista[$n - 1]['data_coleta']];
            }
        }
        return $achado;
    }

    public static function titulo(?int $denominador): string
    {
        return $denominador ? '1:' . $denominador : '—';
    }
}
