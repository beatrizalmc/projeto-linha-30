<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auditoria;
use App\Core\Auth;
use App\Core\Db;
use App\Core\Http;
use App\Core\Session;
use App\Core\View;
use App\Repositories\IdadeGestacional;

final class GestanteController
{
    public static function nova(): void
    {
        View::render('gestante/nova', ['erro' => Session::flash('erro')], 'Nova gestante');
    }

    /** RF04–RF08: gestante + caso + teste inicial. Um teste reagente basta (R18). */
    public static function criar(): void
    {
        $hoje = date('Y-m-d');
        $nome = post_texto('nome', 120);
        $nasc = post_data('data_nascimento');
        $refTipo = post_opcao('ig_ref_tipo', ['DUM', 'USG']);
        $refData = post_data('ig_ref_data');
        $sem = (int) ($_POST['ig_ref_semanas'] ?? 0);
        $dias = (int) ($_POST['ig_ref_dias'] ?? 0);
        $tipo = post_opcao('teste_tipo', ['teste_rapido_treponemico', 'vdrl', 'rpr', 'fta_abs', 'tpha_tppa']);
        $titulo = (int) ($_POST['teste_titulo'] ?? 0);
        $testeData = post_data('teste_data');
        $class = post_opcao('classificacao', ['recente', 'tardia', 'pendente']);

        if ($refTipo === 'DUM') {
            $sem = 0;
            $dias = 0;
        }
        $erro = match (true) {
            $nome === '' || $nasc === null => 'Preencha nome e data de nascimento.',
            $refTipo === null || $refData === null || $refData > $hoje => 'Informe a referência da idade gestacional (DUM ou ultrassonografia) com data válida.',
            $sem > 42 || $dias > 6 || $sem < 0 || $dias < 0 => 'Idade gestacional na referência inválida.',
            $tipo === null || $testeData === null || $testeData > $hoje => 'Informe o teste inicial reagente com data válida.',
            $class === null => 'Informe a classificação clínica (ou pendente).',
            default => null,
        };
        if ($erro !== null) {
            Session::flash('erro', $erro);
            Http::redirecionar('gestantes/nova');
        }

        $ubs = (int) Auth::ubsId();
        $pdo = Db::pdo();
        $pdo->beginTransaction();
        $max = Db::linha("SELECT MAX(CAST(SUBSTRING(identificador_ficticio, 5) AS UNSIGNED)) m FROM gestantes");
        $ident = sprintf('GST-%04d', ((int) ($max['m'] ?? 0)) + 1);
        $dpp = IdadeGestacional::dpp($refData, $sem, $dias);

        Db::executar(
            'INSERT INTO gestantes (ubs_id, identificador_ficticio, nome_ficticio, data_nascimento, telefone_ficticio,
              ig_ref_tipo, ig_ref_data, ig_ref_semanas, ig_ref_dias, dpp, criado_por) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
            [$ubs, $ident, $nome, $nasc, post_texto('telefone', 30), $refTipo, $refData, $sem, $dias, $dpp, Auth::id()]
        );
        $gid = Db::ultimoId();
        Db::executar(
            'INSERT INTO casos (gestante_id, ubs_id, classificacao, classificacao_registrada_por, aberto_em, aberto_por)
             VALUES (?,?,?,?,?,?)',
            [$gid, $ubs, $class, Auth::id(), $hoje, Auth::id()]
        );
        $cid = Db::ultimoId();
        $trep = !in_array($tipo, ['vdrl', 'rpr'], true);
        Db::executar(
            "INSERT INTO exames (caso_id, finalidade, tipo, resultado, titulo_denominador, laboratorio, data_coleta, origem, confirmado_por, confirmado_em)
             VALUES (?, 'diagnostico', ?, 'reagente', ?, ?, ?, 'manual', ?, NOW())",
            [$cid, $tipo, $trep || $titulo < 1 ? null : $titulo, post_texto('teste_local', 120), $testeData, Auth::id()]
        );
        $pdo->commit();
        Auditoria::registrar('criar', 'casos', $cid, null, ['gestante' => $ident, 'classificacao' => $class]);
        Session::flash('ok', "Caso aberto para {$ident}. Inicie o esquema quando indicado.");
        Http::redirecionar('casos/' . $cid);
    }
}
