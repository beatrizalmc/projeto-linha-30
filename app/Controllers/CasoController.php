<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auditoria;
use App\Core\Auth;
use App\Core\Db;
use App\Core\Http;
use App\Core\Session;
use App\Core\View;
use App\Repositories\CasoRepositorio;
use App\Repositories\FichaRepositorio;
use App\Repositories\IdadeGestacional;
use App\Services\LeitorLaudo;
use App\Services\Regras;

final class CasoController
{
    /** Carrega o caso da UBS do usuário ou responde 404 (RNF03, CA37). */
    private static function caso(int $id, bool $exigirAtivo = false): array
    {
        $caso = CasoRepositorio::buscarNaUbs($id, (int) Auth::ubsId());
        if ($caso === null) {
            Auditoria::registrar('acesso_negado', 'casos', $id, null, ['ubs_usuario' => Auth::ubsId()]);
            Http::erro(404, 'Página não encontrada', 'O endereço não existe ou não está disponível para você.');
        }
        if ($exigirAtivo && $caso['status'] !== 'ativo') {
            Http::erro(409, 'Caso encerrado', 'O acompanhamento gestacional deste caso foi encerrado; o histórico é só leitura.');
        }
        return $caso;
    }

    private static function voltar(int $id, string $ancora, ?string $ok = null, ?string $erro = null): never
    {
        if ($ok !== null) {
            Session::flash('ok', $ok);
        }
        if ($erro !== null) {
            Session::flash('erro', $erro);
        }
        Http::redirecionar('casos/' . $id . '#' . $ancora);
    }

    public static function mostrar(int $id): void
    {
        $caso = self::caso($id);
        $ig = IdadeGestacional::naData($caso['ig_ref_data'], (int) $caso['ig_ref_semanas'], (int) $caso['ig_ref_dias'], date('Y-m-d'));
        $esquemas = FichaRepositorio::esquemas($id);
        $vigente = null;
        foreach ($esquemas as $e) {
            if ($e['status'] === 'em_andamento') {
                $vigente = $e;
            }
        }
        $proxima = null;
        if ($vigente !== null && $vigente['doses'] !== []) {
            $ultima = end($vigente['doses']);
            $proxima = Regras::situacaoProximaDose($ultima['data_aplicacao'], date('Y-m-d'), count($vigente['doses']), (int) $vigente['doses_previstas']);
        }
        $exames = FichaRepositorio::exames($id);
        View::render('caso/mostrar', [
            'caso' => $caso, 'ig' => $ig, 'esquemas' => $esquemas, 'vigente' => $vigente, 'proxima' => $proxima,
            'exames' => $exames, 'elevacao' => Regras::elevacaoTitulacao($exames),
            'parcerias' => FichaRepositorio::parcerias($id), 'avaliacoes' => FichaRepositorio::avaliacoes($id),
            'ok' => Session::flash('ok'), 'erro' => Session::flash('erro'), 'laudo' => $_SESSION['laudo'][$id] ?? null,
        ], $caso['identificador_ficticio']);
    }

    /** RF10: iniciar esquema, inclusive no mesmo atendimento da abertura (R18). */
    public static function iniciarEsquema(int $id): void
    {
        $caso = self::caso($id, true);
        if (FichaRepositorio::esquemaVigente($id) !== null) {
            self::voltar($id, 'tratamento', null, 'Já existe um esquema em andamento. Para recomeçar, use "Reiniciar esquema".');
        }
        $doses = (int) ($_POST['doses_previstas'] ?? 0);
        if ($doses < 1 || $doses > 3) {
            self::voltar($id, 'tratamento', null, 'Informe o número de doses previstas (1 a 3).');
        }
        $n = Db::linha('SELECT COALESCE(MAX(numero), 0) + 1 n FROM esquemas WHERE caso_id = ?', [$id]);
        Db::executar(
            'INSERT INTO esquemas (caso_id, numero, classificacao_no_inicio, doses_previstas, iniciado_em, iniciado_por) VALUES (?,?,?,?,CURDATE(),?)',
            [$id, $n['n'], $caso['classificacao'], $doses, Auth::id()]
        );
        Auditoria::registrar('criar', 'esquemas', Db::ultimoId(), null, ['caso' => $id, 'doses_previstas' => $doses]);
        self::voltar($id, 'tratamento', "Esquema {$n['n']} iniciado com {$doses} dose(s) prevista(s).");
    }

    /** RF13: reinício só com confirmação profissional; doses anteriores preservadas. */
    public static function reiniciar(int $id): void
    {
        $caso = self::caso($id, true);
        $vig = FichaRepositorio::esquemaVigente($id);
        $motivo = post_opcao('motivo', ['intervalo_excedido', 'retratamento', 'outro']);
        $doses = (int) ($_POST['doses_previstas'] ?? 0);
        if ($vig === null || $motivo === null || empty($_POST['confirmar']) || $doses < 1 || $doses > 3) {
            self::voltar($id, 'tratamento', null, 'Para reiniciar, escolha o motivo, as doses previstas e confirme a decisão profissional.');
        }
        $pdo = Db::pdo();
        $pdo->beginTransaction();
        Db::executar(
            "UPDATE esquemas SET status = 'interrompido', motivo_interrupcao = ?, motivo_texto = ?, interrompido_em = CURDATE() WHERE id = ?",
            [$motivo, post_texto('motivo_texto'), $vig['id']]
        );
        Db::executar(
            'INSERT INTO esquemas (caso_id, numero, classificacao_no_inicio, doses_previstas, iniciado_em, iniciado_por) VALUES (?,?,?,?,CURDATE(),?)',
            [$id, (int) $vig['numero'] + 1, $caso['classificacao'], $doses, Auth::id()]
        );
        $novo = Db::ultimoId();
        $pdo->commit();
        Auditoria::registrar('reiniciar', 'esquemas', $novo, ['interrompido' => (int) $vig['id']], ['motivo' => $motivo]);
        self::voltar($id, 'tratamento', 'Esquema ' . $vig['numero'] . ' interrompido (doses preservadas) e esquema ' . ((int) $vig['numero'] + 1) . ' iniciado.');
    }

    /** RF11, RF12: registra a dose; avisa antes de salvar se o intervalo for menor que 7 dias. */
    public static function registrarDose(int $id): void
    {
        self::caso($id, true);
        $vig = FichaRepositorio::esquemaVigente($id);
        $data = post_data('data_aplicacao');
        $med = post_opcao('medicamento', ['benzilpenicilina_benzatina', 'outro']);
        $aplic = (int) ($_POST['aplicacoes'] ?? 0);
        if ($vig === null) {
            self::voltar($id, 'tratamento', null, 'Inicie um esquema antes de registrar doses.');
        }
        if ($data === null || $data > date('Y-m-d') || $med === null || !in_array($aplic, [1, 2], true)) {
            self::voltar($id, 'tratamento', null, 'Confira a data (não pode ser futura), o medicamento e o número de aplicações.');
        }
        $ant = Db::linha(
            "SELECT COUNT(*) n, MAX(data_aplicacao) ultima FROM doses WHERE esquema_id = ? AND status_registro = 'ativo'",
            [$vig['id']]
        );
        if ((int) $ant['n'] >= (int) $vig['doses_previstas']) {
            self::voltar($id, 'tratamento', null, 'Todas as doses previstas deste esquema já foram registradas.');
        }
        $intervalo = null;
        $alerta = null;
        if ((int) $ant['n'] > 0) {
            if ($data <= $ant['ultima']) {
                self::voltar($id, 'tratamento', null, 'A data precisa ser posterior à dose anterior (' . data_br($ant['ultima']) . ').');
            }
            $intervalo = Regras::dias($ant['ultima'], $data);
            $alerta = Regras::intervaloAlerta($intervalo);
            if ($alerta === 'antecipada' && empty($_POST['confirmar_antecipada'])) {
                self::voltar($id, 'tratamento', null, "Intervalo de {$intervalo} dias, menor que 7: a NT 14/2023 considera inadequado. Se mesmo assim a dose foi aplicada, marque a confirmação e salve de novo.");
            }
        }
        $num = (int) $ant['n'] + 1;
        Db::executar(
            'INSERT INTO doses (esquema_id, numero_dose, data_aplicacao, medicamento, medicamento_outro, dose_ui, aplicacoes, lote, aplicado_por, intervalo_dias, intervalo_alerta, registrado_por)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
            [$vig['id'], $num, $data, $med, $med === 'outro' ? post_texto('medicamento_outro', 120) : null,
             $med === 'benzilpenicilina_benzatina' ? 2400000 : null, $aplic, post_texto('lote', 60), post_texto('aplicado_por', 120),
             $intervalo, $alerta, Auth::id()]
        );
        Auditoria::registrar('criar', 'doses', Db::ultimoId(), null, ['esquema' => (int) $vig['id'], 'dose' => $num, 'intervalo' => $intervalo]);
        $msg = "{$num}ª dose registrada.";
        if ($num >= (int) $vig['doses_previstas']) {
            Db::executar("UPDATE esquemas SET status = 'concluido' WHERE id = ?", [$vig['id']]);
            $msg .= ' Esquema concluído.';
        }
        if ($alerta === 'excedido') {
            $msg .= " Atenção: intervalo de {$intervalo} dias, acima de 9; avalie o reinício do esquema.";
        }
        self::voltar($id, 'tratamento', $msg);
    }

    /** RF17: exame de controle manual. Testes treponêmicos não servem para controle (R08, CA18). */
    public static function registrarExame(int $id): void
    {
        self::caso($id, true);
        $tipo = post_opcao('tipo', ['vdrl', 'rpr', 'teste_rapido_treponemico', 'fta_abs', 'tpha_tppa']);
        $res = post_opcao('resultado', ['reagente', 'nao_reagente']);
        $data = post_data('data_coleta');
        $titulo = (int) ($_POST['titulo'] ?? 0);
        if ($tipo !== null && !in_array($tipo, Regras::NAO_TREPONEMICOS, true)) {
            self::voltar($id, 'exames', null, 'Testes treponêmicos podem continuar reagentes após tratamento adequado e não servem para monitorar a resposta. Use VDRL ou RPR.');
        }
        if ($tipo === null || $res === null || $data === null || $data > date('Y-m-d')) {
            self::voltar($id, 'exames', null, 'Confira o método, o resultado e a data da coleta.');
        }
        if ($res === 'reagente' && $titulo > 0 && ($titulo & ($titulo - 1)) !== 0) {
            self::voltar($id, 'exames', null, 'Titulação inválida: use 1:1, 1:2, 1:4, 1:8...');
        }
        $laudo = !empty($_POST['usar_laudo']) ? ($_SESSION['laudo'][$id] ?? null) : null;
        Db::executar(
            "INSERT INTO exames (caso_id, finalidade, tipo, resultado, titulo_denominador, laboratorio, data_coleta, laudo_texto, origem, confirmado_por, confirmado_em)
             VALUES (?, 'controle', ?, ?, ?, ?, ?, ?, ?, ?, NOW())",
            [$id, $tipo, $res, $res === 'reagente' && $titulo > 0 ? $titulo : null, post_texto('laboratorio', 120), $data,
             $laudo['texto'] ?? null, $laudo['origem'] ?? 'manual', Auth::id()]
        );
        unset($_SESSION['laudo'][$id]);
        Auditoria::registrar('criar', 'exames', Db::ultimoId(), null, ['tipo' => $tipo, 'resultado' => $res, 'titulo' => $titulo]);
        self::voltar($id, 'exames', 'Exame registrado.');
    }

    public static function novaParceria(int $id): void
    {
        self::caso($id, true);
        $sit = post_opcao('situacao', ['nao_abordada', 'abordagem_agendada', 'testada', 'em_tratamento', 'tratada', 'recusou', 'sem_contato', 'desconhecida']);
        $aut = post_opcao('autorizacao', ['sim', 'nao', 'com_apoio_profissional', 'nao_informada']);
        if ($sit === null || $aut === null) {
            self::voltar($id, 'parcerias', null, 'Informe a situação e a autorização de comunicação.');
        }
        $n = Db::linha('SELECT COUNT(*) + 1 n FROM parcerias WHERE caso_id = ?', [$id]);
        Db::executar(
            'INSERT INTO parcerias (caso_id, rotulo, data_ultima_exposicao, situacao, autorizacao_comunicacao, autorizacao_registrada_em, observacao) VALUES (?,?,?,?,?,NOW(),?)',
            [$id, 'Parceria ' . $n['n'], post_data('data_ultima_exposicao'), $sit, $aut, post_texto('observacao')]
        );
        Auditoria::registrar('criar', 'parcerias', Db::ultimoId(), null, ['situacao' => $sit, 'autorizacao' => $aut]);
        self::voltar($id, 'parcerias', 'Parceria ' . $n['n'] . ' registrada.');
    }

    /** Mudança de situação fica na auditoria com antes e depois. */
    public static function atualizarParceria(int $id, int $pid): void
    {
        self::caso($id, true);
        $p = Db::linha('SELECT * FROM parcerias WHERE id = ? AND caso_id = ?', [$pid, $id]);
        $sit = post_opcao('situacao', ['nao_abordada', 'abordagem_agendada', 'testada', 'em_tratamento', 'tratada', 'recusou', 'sem_contato', 'desconhecida']);
        $aut = post_opcao('autorizacao', ['sim', 'nao', 'com_apoio_profissional', 'nao_informada']);
        if ($p === null || $sit === null || $aut === null) {
            self::voltar($id, 'parcerias', null, 'Não foi possível atualizar a parceria.');
        }
        Db::executar('UPDATE parcerias SET situacao = ?, autorizacao_comunicacao = ?, autorizacao_registrada_em = NOW() WHERE id = ?', [$sit, $aut, $pid]);
        Auditoria::registrar('atualizar', 'parcerias', $pid,
            ['situacao' => $p['situacao'], 'autorizacao' => $p['autorizacao_comunicacao']], ['situacao' => $sit, 'autorizacao' => $aut]);
        self::voltar($id, 'parcerias', $p['rotulo'] . ' atualizada.');
    }

    /** RF22: histórico cronológico, sem sobrescrever. */
    public static function registrarAvaliacao(int $id): void
    {
        self::caso($id, true);
        $data = post_data('data_avaliacao');
        $sit = post_opcao('situacao', ['ausencia', 'persistencia', 'reaparecimento', 'surgimento', 'nao_avaliado']);
        if ($data === null || $data > date('Y-m-d') || $sit === null) {
            self::voltar($id, 'avaliacao', null, 'Informe a data e a situação da avaliação.');
        }
        Db::executar(
            'INSERT INTO avaliacoes_clinicas (caso_id, data_avaliacao, situacao, observacao, registrado_por) VALUES (?,?,?,?,?)',
            [$id, $data, $sit, post_texto('observacao', 1000), Auth::id()]
        );
        Auditoria::registrar('criar', 'avaliacoes_clinicas', Db::ultimoId(), null, ['situacao' => $sit]);
        self::voltar($id, 'avaliacao', 'Avaliação registrada.');
    }

    /** RF18, RF19: lê o laudo e mostra os dados para conferência; não grava nada. */
    public static function lerLaudo(int $id): void
    {
        self::caso($id, true);
        $texto = post_texto('laudo', 2000);
        if ($texto === '') {
            self::voltar($id, 'exames', null, 'Cole o texto do laudo fictício.');
        }
        $r = LeitorLaudo::ler($texto);
        $_SESSION['laudo'][$id] = $r + ['texto' => $texto];
        Auditoria::registrar('ler_laudo', 'casos', $id, null, ['origem' => $r['origem']]);
        self::voltar($id, 'exames');
    }

    public static function descartarLaudo(int $id): void
    {
        self::caso($id);
        unset($_SESSION['laudo'][$id]);
        self::voltar($id, 'exames');
    }

    /** RF29–RF31: encerramento por parto, transferência ou perda de seguimento. Não significa cura. */
    public static function encerrar(int $id): void
    {
        $caso = self::caso($id, true);
        $tipo = post_opcao('tipo', ['parto', 'transferencia', 'perda_seguimento']);
        $data = post_data('data');
        $detalhe = post_texto('detalhe');
        $conf = post_opcao('confirmacao', ['calculo', 'adequado', 'inadequado', 'indeterminado']);
        $just = post_texto('justificativa', 1000);
        if ($tipo === null || $data === null || $data > date('Y-m-d') || $data < $caso['aberto_em'] && $tipo !== 'parto') {
            self::voltar($id, 'encerramento', null, 'Informe o tipo de encerramento e uma data válida, que não pode ser futura.');
        }
        if ($tipo !== 'parto' && $detalhe === '') {
            self::voltar($id, 'encerramento', null, 'Informe o destino da transferência ou a justificativa da perda de seguimento.');
        }
        if ($tipo === 'parto') {
            $esq = FichaRepositorio::esquemas($id);
            $calc = Regras::adequacao($esq, $data, $caso['classificacao'], (bool) $caso['avaliacao_individualizada']);
            $confirmada = ($conf === null || $conf === 'calculo') ? $calc['resultado'] : $conf;
            if ($confirmada !== $calc['resultado'] && $just === '') {
                self::voltar($id, 'encerramento', null, 'Para registrar um resultado diferente do cálculo, escreva a justificativa profissional.');
            }
            $validoId = count($esq) === 1 ? (int) $esq[0]['id'] : null;
        } else {
            $calc = ['resultado' => 'nao_aplicavel', 'motivos' => ['não se aplica a ' . str_replace('_', ' ', $tipo)]];
            $confirmada = 'nao_aplicavel';
            $validoId = null;
        }
        $pdo = Db::pdo();
        $pdo->beginTransaction();
        if ($tipo === 'parto') {
            Db::executar('UPDATE gestantes SET data_parto = ? WHERE id = ?', [$data, $caso['gestante_id']]);
        }
        Db::executar(
            "UPDATE casos SET status = 'encerrado', encerramento_tipo = ?, encerrado_em = ?, encerramento_detalhe = ?, encerrado_por = ?,
                    adequacao_calculada = ?, adequacao_motivos = ?, adequacao_confirmada = ?, adequacao_justificativa = ?,
                    adequacao_confirmada_por = ?, esquema_valido_id = ? WHERE id = ?",
            [$tipo, $data, $detalhe, Auth::id(), $calc['resultado'], implode('; ', $calc['motivos']), $confirmada,
             $just ?: null, Auth::id(), $validoId, $id]
        );
        $pdo->commit();
        Auditoria::registrar('encerrar', 'casos', $id, ['status' => 'ativo'],
            ['tipo' => $tipo, 'adequacao_calculada' => $calc['resultado'], 'adequacao_confirmada' => $confirmada]);
        self::voltar($id, 'encerramento', 'Acompanhamento gestacional encerrado.');
    }
}
