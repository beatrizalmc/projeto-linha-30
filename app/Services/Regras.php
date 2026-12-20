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

    /**
     * R04, R05, R07, V09 e V08 (versão 1): adequação no encerramento por parto.
     * Indeterminado quando falta informação; nunca supõe dado ausente.
     * A parceria NÃO entra no cálculo (R07). A 28ª semana não é limite (R05).
     *
     * @param list<array{doses: list<array{data_aplicacao:string, medicamento:string}>}> $esquemas
     * @return array{resultado:string, motivos:list<string>}
     */
    public static function adequacao(array $esquemas, ?string $dataParto, string $classificacao, bool $individualizada): array
    {
        $faltas = [];
        if ($individualizada) {
            $faltas[] = 'caso marcado para avaliação individualizada';
        }
        if ($classificacao === 'pendente') {
            $faltas[] = 'classificação clínica pendente';
        }
        if ($dataParto === null) {
            $faltas[] = 'data efetiva do parto não informada';
        }
        if (count($esquemas) > 1) {
            $faltas[] = 'esquemas múltiplos exigem análise profissional';
        }
        if ($faltas !== []) {
            return ['resultado' => 'indeterminado', 'motivos' => $faltas];
        }
        if ($esquemas === [] || $esquemas[0]['doses'] === []) {
            return ['resultado' => 'inadequado', 'motivos' => ['nenhuma dose registrada']];
        }

        $doses = $esquemas[0]['doses'];
        usort($doses, static fn ($a, $b) => strcmp($a['data_aplicacao'], $b['data_aplicacao']));
        $motivos = [];
        foreach ($doses as $d) {
            if ($d['medicamento'] !== 'benzilpenicilina_benzatina') {
                $motivos[] = 'medicamento diferente de benzilpenicilina benzatina';
                break;
            }
        }
        $necessarias = $classificacao === 'recente' ? 1 : 3;
        if (count($doses) < $necessarias) {
            $motivos[] = 'esquema incompleto (' . count($doses) . " de {$necessarias} doses)";
        }
        $inicio = $doses[0]['data_aplicacao'];
        if (self::dias($inicio, $dataParto) < 30) {
            $motivos[] = 'início com menos de 30 dias de antecedência do parto';
        }
        if (end($doses)['data_aplicacao'] >= $dataParto) {
            $motivos[] = 'tratamento não concluído antes do parto';
        }
        for ($i = 1, $n = count($doses); $i < $n; $i++) {
            $intv = self::dias($doses[$i - 1]['data_aplicacao'], $doses[$i]['data_aplicacao']);
            if ($intv < 7) {
                $motivos[] = "intervalo menor que 7 dias ({$intv} dias)";
            } elseif ($intv > 9) {
                $motivos[] = "intervalo acima de 9 dias ({$intv} dias)";
            }
        }
        return $motivos === []
            ? ['resultado' => 'adequado', 'motivos' => ['todos os critérios cumpridos']]
            : ['resultado' => 'inadequado', 'motivos' => $motivos];
    }

    public static function titulo(?int $denominador): string
    {
        return $denominador ? '1:' . $denominador : '—';
    }
}
