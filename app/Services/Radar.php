<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Db;
use App\Repositories\FichaRepositorio;

/**
 * Radar simples (escopo enxuto): calculado ao abrir a página, sem tabela de alertas.
 * Nenhum texto afirma diagnóstico; todos pedem avaliação ou ação da equipe.
 */
final class Radar
{
    /** @return list<array{caso_id:int, ident:string, nome:string, dpp:string, prioridade:int, categoria:string, titulo:string, detalhe:string}> */
    public static function pendencias(int $ubsId, ?string $hoje = null): array
    {
        $hoje ??= date('Y-m-d');
        $casos = Db::linhas(
            "SELECT c.id, g.identificador_ficticio AS ident, g.nome_ficticio AS nome, g.dpp
               FROM casos c JOIN gestantes g ON g.id = c.gestante_id
              WHERE c.ubs_id = ? AND c.status = 'ativo'",
            [$ubsId]
        );
        $itens = [];
        foreach ($casos as $c) {
            $add = static function (int $prio, string $cat, string $titulo, string $detalhe) use (&$itens, $c): void {
                $itens[] = ['caso_id' => (int) $c['id'], 'ident' => $c['ident'], 'nome' => $c['nome'], 'dpp' => $c['dpp'],
                            'prioridade' => $prio, 'categoria' => $cat, 'titulo' => $titulo, 'detalhe' => $detalhe];
            };

            // Elevação de titulação (R10), mesmo método
            $elev = Regras::elevacaoTitulacao(FichaRepositorio::exames((int) $c['id']));
            if ($elev !== null) {
                $add(1, 'Clínico', 'Elevação de titulação',
                    Regras::NOME_TESTE[$elev['tipo']] . ' ' . Regras::titulo($elev['anterior']) . ' → ' . Regras::titulo($elev['atual'])
                    . '. Avaliar possível reinfecção ou falha.');
            }

            // Manifestação clínica (R11): avaliação mais recente
            $aval = FichaRepositorio::avaliacoes((int) $c['id'])[0] ?? null;
            if ($aval !== null && in_array($aval['situacao'], ['persistencia', 'reaparecimento'], true)) {
                $add(1, 'Clínico', 'Manifestação clínica',
                    ['persistencia' => 'Persistência', 'reaparecimento' => 'Reaparecimento'][$aval['situacao']] . ' registrada em ' . data_br($aval['data_avaliacao']) . '. Avaliar possível reinfecção ou falha.');
            }

            // Tratamento (R03, R18)
            $esq = FichaRepositorio::esquemaVigente((int) $c['id']);
            $temEsquema = Db::linha('SELECT COUNT(*) n FROM esquemas WHERE caso_id = ?', [$c['id']]);
            if ((int) $temEsquema['n'] === 0) {
                $add(2, 'Operacional', 'Tratamento não iniciado', 'Nenhum esquema registrado. Um teste reagente basta para iniciar.');
            } elseif ($esq !== null) {
                $ult = Db::linha(
                    "SELECT COUNT(*) n, MAX(data_aplicacao) ultima FROM doses WHERE esquema_id = ? AND status_registro = 'ativo'",
                    [$esq['id']]
                );
                if ((int) $ult['n'] > 0) {
                    $s = Regras::situacaoProximaDose($ult['ultima'], $hoje, (int) $ult['n'], (int) $esq['doses_previstas']);
                    $prox = ((int) $ult['n'] + 1) . 'ª dose';
                    if ($s !== null) {
                        match ($s['codigo']) {
                            'O1' => $add(2, 'Operacional', 'Reinício indicado', "{$s['dias']} dias desde a última dose. Reinício só com confirmação profissional."),
                            'O2' => $add(2, 'Operacional', 'Dose atrasada', "{$prox}: {$s['dias']}º dia desde a última dose. Fazer busca ativa."),
                            'O4' => $add(3, 'Operacional', 'Dose vence hoje', "{$prox}: 7º dia desde a última dose."),
                        };
                    }
                }
            }

            // Parcerias (R15, O6 e O9)
            foreach (FichaRepositorio::parcerias((int) $c['id']) as $p) {
                if (in_array($p['situacao'], ['recusou', 'sem_contato'], true)) {
                    $add(3, 'Operacional', 'Avaliar situação da parceria', $p['rotulo'] . ': ' . str_replace('_', ' ', $p['situacao']) . '. Não altera a adequação do tratamento materno.');
                } elseif ($p['situacao'] !== 'tratada') {
                    $add(3, 'Operacional', 'Parceria pendente', $p['rotulo'] . ': sem tratamento registrado.');
                }
            }
        }
        usort($itens, static fn ($a, $b) => [$a['prioridade'], $a['categoria'] === 'Clínico' ? 0 : 1, $a['dpp']]
                                          <=> [$b['prioridade'], $b['categoria'] === 'Clínico' ? 0 : 1, $b['dpp']]);
        return $itens;
    }
}
