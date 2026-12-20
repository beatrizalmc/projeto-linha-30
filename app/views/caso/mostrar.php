<?php
/** @var array $caso @var array $ig @var list<array> $esquemas @var ?array $vigente @var ?array $proxima
 *  @var list<array> $exames @var ?array $elevacao @var list<array> $parcerias @var list<array> $avaliacoes */
use App\Services\Regras;
$ativo = $caso['status'] === 'ativo';
$sitP = ['nao_abordada' => 'Não abordada', 'abordagem_agendada' => 'Abordagem agendada', 'testada' => 'Testada', 'em_tratamento' => 'Em tratamento',
         'tratada' => 'Tratada', 'recusou' => 'Recusou', 'sem_contato' => 'Sem contato', 'desconhecida' => 'Desconhecida'];
$autP = ['sim' => 'Autorizada', 'nao' => 'Não autorizada', 'com_apoio_profissional' => 'Autorizada, com apoio profissional', 'nao_informada' => 'Não informada'];
$sitA = ['ausencia' => 'Ausência de manifestações', 'persistencia' => 'Persistência', 'reaparecimento' => 'Reaparecimento', 'surgimento' => 'Surgimento', 'nao_avaliado' => 'Não avaliado'];
$stE = ['em_andamento' => 'Em andamento', 'concluido' => 'Concluído', 'interrompido' => 'Interrompido'];
$intv = ['antecipada' => 'menor que 7 dias', 'ok' => '7 dias', 'atraso' => 'atraso (8–9 dias)', 'excedido' => 'acima de 9 dias'];
$opts = static function (array $mapa, ?string $sel = null): string {
    $h = ''; foreach ($mapa as $v => $t) { $h .= '<option value="' . e($v) . '"' . ($v === $sel ? ' selected' : '') . '>' . e($t) . '</option>'; } return $h;
};
$hoje = date('Y-m-d');
$adeqN = ['adequado' => 'Adequado', 'inadequado' => 'Inadequado', 'indeterminado' => 'Indeterminado', 'nao_aplicavel' => 'Não aplicável'];
$encN = ['parto' => 'Parto', 'transferencia' => 'Transferência', 'perda_seguimento' => 'Perda de seguimento'];
$ld = $laudo['dados'] ?? null;
$pref = ['tipo' => in_array($ld['tipo'] ?? '', ['vdrl', 'rpr'], true) ? $ld['tipo'] : 'vdrl', 'resultado' => $ld['resultado'] ?? 'reagente',
         'titulo' => $ld['titulo'] ?? '', 'data' => $ld['data'] ?? ''];
?>
<?php
$ultimo = null; foreach ($exames as $x) { if (in_array($x['tipo'], Regras::NAO_TREPONEMICOS, true)) { $ultimo = $x; } }
$esqV = null; foreach ($esquemas as $e) { if ($vigente && (int) $e['id'] === (int) $vigente['id']) { $esqV = $e; } }
$ultDose = null; if ($esqV && $esqV['doses']) { $ultDose = end($esqV['doses']); }
if ($esqV) { $trat = 'Esquema ' . (int) $esqV['numero'] . ' · ' . count($esqV['doses']) . ' de ' . (int) $esqV['doses_previstas'] . ' doses'; }
elseif ($esquemas !== []) { $trat = 'Esquema ' . (int) end($esquemas)['numero'] . ' · ' . mb_strtolower($stE[end($esquemas)['status']]); }
else { $trat = 'Não iniciado'; }
if ($proxima) { $prox = ['O4' => 'Vence hoje', 'O2' => 'Atrasada · ' . $proxima['dias'] . 'º dia', 'O1' => 'Reinício indicado'][$proxima['codigo']]; }
elseif ($esqV && $ultDose && count($esqV['doses']) < (int) $esqV['doses_previstas']) { $prox = data_br(date('Y-m-d', strtotime($ultDose['data_aplicacao'] . ' +7 days'))); }
elseif ($esqV && !$ultDose) { $prox = '1ª dose pendente'; }
else { $prox = '—'; }
$pendP = count(array_filter($parcerias, static fn ($p) => $p['situacao'] !== 'tratada'));
$alertaDose = $proxima && $proxima['codigo'] !== 'O4';
$classN = ['recente' => 'Recente', 'tardia' => 'Tardia ou duração ignorada', 'pendente' => 'Classificação pendente'];
?>
<a class="voltar" href="<?= e(url('radar')) ?>">← Radar do dia</a>
<header class="resumo">
  <div class="resumo-id">
    <span class="avatar grande" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($caso['nome_ficticio'], 0, 1))) ?></span>
    <div>
      <h1><?= e($caso['nome_ficticio']) ?></h1>
      <p class="sub"><?= e($caso['identificador_ficticio']) ?> · <?= e($caso['ubs_nome']) ?></p>
    </div>
    <div class="selos">
      <span class="selo <?= $ativo ? 'verde' : 'cinza' ?>"><?= $ativo ? 'Caso ativo' : 'Acompanhamento gestacional encerrado' ?></span>
      <span class="selo">Classificação: <?= e($classN[$caso['classificacao']] ?? $caso['classificacao']) ?></span>
    </div>
  </div>
  <dl class="indicadores">
    <div><dt>Idade gestacional</dt><dd><?= (int) $ig['semanas'] ?> sem + <?= (int) $ig['dias'] ?> d</dd><dd class="sub">DPP <?= e(data_br($caso['dpp'])) ?> (<?= e($caso['ig_ref_tipo']) ?>)</dd></div>
    <div><dt>Tratamento</dt><dd><?= e($trat) ?></dd></div>
    <div class="<?= $alertaDose ? 'alerta' : ($proxima ? 'atencao' : '') ?>"><dt>Próxima dose</dt><dd><?= e($prox) ?></dd></div>
    <div class="<?= $elevacao ? 'alerta' : '' ?>"><dt>Último controle</dt><dd><?= $ultimo ? e(Regras::NOME_TESTE[$ultimo['tipo']] . ' ' . ($ultimo['titulo_denominador'] ? Regras::titulo((int) $ultimo['titulo_denominador']) : ($ultimo['resultado'] === 'reagente' ? 'reagente' : 'não reagente'))) : '—' ?></dd><?php if ($ultimo): ?><dd class="sub"><?= e(data_br($ultimo['data_coleta'])) ?></dd><?php endif; ?></div>
    <div class="<?= $pendP > 0 ? 'atencao' : '' ?>"><dt>Parcerias</dt><dd><?= count($parcerias) ?> registrada(s)</dd><dd class="sub"><?= $pendP ?> sem tratamento concluído</dd></div>
  </dl>
</header>
<?php if (!$ativo): ?>
<div class="cartao encerrado">
  <h2>Acompanhamento gestacional encerrado · <?= e($encN[$caso['encerramento_tipo']] ?? '') ?></h2>
  <p>Em <?= e(data_br($caso['encerrado_em'])) ?><?= $caso['encerramento_detalhe'] ? ' · ' . e($caso['encerramento_detalhe']) : '' ?>. O encerramento não significa cura clínica nem sorológica; o histórico fica disponível só para leitura.</p>
  <p><strong>Adequação do tratamento:</strong> <?= e($adeqN[$caso['adequacao_confirmada']] ?? '—') ?>
    <span class="sub">(cálculo do sistema: <?= e($adeqN[$caso['adequacao_calculada']] ?? '—') ?>; <?= e((string) $caso['adequacao_motivos']) ?>)</span></p>
  <?php if ($caso['adequacao_justificativa']): ?><p class="sub">Justificativa profissional: <?= e($caso['adequacao_justificativa']) ?></p><?php endif; ?>
</div>
<?php endif; ?>
<?php if ($ok): ?><p class="mensagem ok" role="status"><?= e($ok) ?></p><?php endif; ?>
<?php if ($erro): ?><p class="mensagem erro" role="alert"><?= e($erro) ?></p><?php endif; ?>
<?php if ($elevacao): ?>
<div class="mensagem clinica" role="note"><strong>Elevação de titulação:</strong> <?= e(Regras::NOME_TESTE[$elevacao['tipo']]) ?>
  <?= e(Regras::titulo($elevacao['anterior'])) ?> → <?= e(Regras::titulo($elevacao['atual'])) ?> (<?= e(data_br($elevacao['data'])) ?>).
  Avaliar possível reinfecção ou falha. O alerta não confirma diagnóstico.</div>
<?php endif; ?>
<nav class="abas" role="tablist" aria-label="Seções do caso" data-abas>
  <a role="tab" href="#tratamento" aria-controls="tratamento">Tratamento</a>
  <a role="tab" href="#exames" aria-controls="exames">Exames <span class="contagem"><?= count($exames) ?></span></a>
  <a role="tab" href="#parcerias" aria-controls="parcerias">Parcerias <span class="contagem"><?= count($parcerias) ?></span></a>
  <a role="tab" href="#avaliacao" aria-controls="avaliacao">Avaliação clínica</a>
  <?php if ($ativo): ?><a role="tab" href="#encerramento" aria-controls="encerramento">Encerramento</a><?php endif; ?>
</nav>

<div class="ficha">
<section id="tratamento" class="cartao painel" role="tabpanel">
  <h2>Tratamento</h2>
  <div class="duas-colunas">
  <div class="historico">
  <?php if ($esquemas === []): ?><p>Nenhum esquema registrado.</p><?php endif; ?>
  <?php foreach (array_reverse($esquemas) as $e): ?>
    <div class="esquema<?= $e['status'] === 'interrompido' ? ' apagado' : '' ?>">
      <h3>Esquema <?= (int) $e['numero'] ?> · <?= e($stE[$e['status']]) ?></h3>
      <p class="sub"><?= (int) $e['doses_previstas'] ?> dose(s) prevista(s) · iniciado em <?= e(data_br($e['iniciado_em'])) ?>
        <?= $e['status'] === 'interrompido' ? ' · interrompido em ' . e(data_br($e['interrompido_em'])) . ' (' . e(str_replace('_', ' ', (string) $e['motivo_interrupcao'])) . '); doses preservadas' : '' ?></p>
      <?php if ($e['doses']): ?>
      <ul class="lista linha-tempo">
        <?php foreach ($e['doses'] as $d): ?>
          <li><span><?= (int) $d['numero_dose'] ?>ª dose · <?= e(data_br($d['data_aplicacao'])) ?></span>
              <span class="sub"><?= $d['medicamento'] === 'outro' ? e('Outro: ' . $d['medicamento_outro']) : 'Benzilpenicilina benzatina' ?> · <?= (int) $d['aplicacoes'] ?> aplicação(ões)<?= $d['intervalo_alerta'] ? ' · intervalo ' . e($intv[$d['intervalo_alerta']]) : '' ?></span></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
  <?php if ($proxima): ?><p class="mensagem <?= $proxima['codigo'] === 'O4' ? 'info' : 'erro' ?>">
    <?= ['O4' => 'A próxima dose vence hoje (7º dia).', 'O2' => "Dose atrasada: {$proxima['dias']}º dia desde a última.", 'O1' => "{$proxima['dias']} dias desde a última dose: reinício indicado, para avaliação profissional."][$proxima['codigo']] ?></p><?php endif; ?>

  </div>
  <div class="acoes">
  <?php if ($ativo && $vigente === null): ?>
  <form method="post" action="<?= e(url('casos/' . $caso['id'] . '/esquemas')) ?>" class="form grade caixa-form">
    <h3>Iniciar tratamento</h3>
    <?= csrf_campo() ?>
    <label>Doses previstas <select name="doses_previstas"><option value="1"<?= $caso['classificacao'] === 'recente' ? ' selected' : '' ?>>1 (recente)</option><option value="3"<?= $caso['classificacao'] !== 'recente' ? ' selected' : '' ?>>3 (tardia ou duração ignorada)</option></select></label>
    <button class="botao">Iniciar esquema</button>
  </form>
  <?php elseif ($ativo): ?>
  <form method="post" action="<?= e(url('casos/' . $caso['id'] . '/doses')) ?>" class="form grade caixa-form">
    <h3>Registrar nova dose</h3>
    <?= csrf_campo() ?>
    <label>Data da aplicação <input type="date" name="data_aplicacao" max="<?= e($hoje) ?>" value="<?= e($hoje) ?>" required></label>
    <label class="largo">Medicamento <select name="medicamento"><option value="benzilpenicilina_benzatina">Benzilpenicilina benzatina</option><option value="outro">Outro</option></select></label>
    <label>Qual (se outro) <input name="medicamento_outro" maxlength="120"></label>
    <label class="largo">Aplicações <select name="aplicacoes"><option value="2">2 (1,2 milhão UI em cada glúteo)</option><option value="1">1</option></select></label>
    <label>Lote <input name="lote" maxlength="60"></label>
    <label>Aplicado por <input name="aplicado_por" maxlength="120"></label>
    <label class="check"><input type="checkbox" name="confirmar_antecipada" value="1"> Confirmo o registro com intervalo menor que 7 dias</label>
    <div><button class="botao">Registrar dose</button></div>
  </form>
  <details>
    <summary>Reiniciar esquema</summary>
    <form method="post" action="<?= e(url('casos/' . $caso['id'] . '/reinicio')) ?>" class="form grade">
      <?= csrf_campo() ?>
      <label>Motivo <select name="motivo"><option value="intervalo_excedido">Intervalo excedido</option><option value="retratamento">Retratamento</option><option value="outro">Outro</option></select></label>
      <label>Detalhe <input name="motivo_texto" maxlength="255"></label>
      <label>Doses previstas no novo esquema <select name="doses_previstas"><option value="3">3</option><option value="1">1</option></select></label>
      <label class="check"><input type="checkbox" name="confirmar" value="1" required> Confirmo a decisão profissional de reiniciar</label>
      <div><button class="botao secundario">Interromper e iniciar novo esquema</button></div>
    </form>
  </details>
  <?php endif; ?>
  </div>
  </div>
</section>

<section id="exames" class="cartao painel" role="tabpanel">
  <h2>Exames</h2>
  <div class="tabela-caixa">
  <table class="tabela">
    <thead><tr><th scope="col" class="w15">Coleta</th><th scope="col" class="w20">Exame</th><th scope="col" class="w20">Resultado</th><th scope="col" class="w20">Valor de referência</th><th scope="col" class="w25">Laboratório</th></tr></thead>
    <tbody>
    <?php foreach (array_reverse($exames) as $x): $reag = $x['resultado'] === 'reagente'; ?>
      <tr>
        <td><?= e(data_br($x['data_coleta'])) ?></td>
        <td><?= e(Regras::NOME_TESTE[$x['tipo']]) ?><span class="sub bloco"><?= $x['finalidade'] === 'diagnostico' ? 'Teste inicial' : 'Controle' ?></span></td>
        <td class="<?= $reag ? 'fora' : '' ?>"><?= $reag ? 'Reagente' : 'Não reagente' ?><?= $x['titulo_denominador'] ? ' · ' . e(Regras::titulo((int) $x['titulo_denominador'])) : '' ?></td>
        <td><?= e(Regras::REFERENCIA[$x['tipo']]) ?></td>
        <td><?= e($x['laboratorio'] ?: '—') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <p class="nota">Valores de referência conforme o teste; confira sempre o laudo do laboratório. Testes treponêmicos podem continuar reagentes após o tratamento e não servem para monitorar a resposta.</p>
  <?php if ($ativo): ?>
  <div class="duas-colunas">
  <form method="post" action="<?= e(url('casos/' . $caso['id'] . '/laudo')) ?>" class="form grade caixa-form">
    <h3>Ler laudo com IA</h3>
    <?= csrf_campo() ?>
    <label class="largo">Colar laudo fictício (sem nome ou documento da gestante)
      <textarea name="laudo" rows="4" maxlength="2000" placeholder="Ex.: VDRL: REAGENTE · Titulação 1:16 · Coleta 05/12/2026"></textarea></label>
    <div><button class="botao secundario">Ler laudo com IA</button></div>
  </form>
  <div class="caixa-form<?= $laudo ? ' conferir' : '' ?>">
    <?php if ($laudo): ?>
  <div class="mensagem info" role="status">
    <strong>Dados extraídos <?= $laudo['origem'] === 'ia' ? 'pela IA' : 'pela regra de reserva' ?>: confira e corrija antes de salvar.</strong>
    Nada foi gravado ainda.<?= $laudo['aviso'] ? ' ' . e($laudo['aviso']) : '' ?>
  </div>
  <?php endif; ?>
  <form method="post" action="<?= e(url('casos/' . $caso['id'] . '/exames')) ?>" class="form grade">
    <h3><?= $laudo ? 'Conferir dados do laudo' : 'Registrar exame de controle' ?></h3>
    <?= csrf_campo() ?>
    <?php if ($laudo): ?><input type="hidden" name="usar_laudo" value="1"><?php endif; ?>
    <label>Método <select name="tipo"><?= $opts(['vdrl' => 'VDRL', 'rpr' => 'RPR'], $pref['tipo']) ?></select></label>
    <label>Resultado <select name="resultado"><?= $opts(['reagente' => 'Reagente', 'nao_reagente' => 'Não reagente'], $pref['resultado']) ?></select></label>
    <label>Titulação, 1: <input type="number" name="titulo" min="1" max="2048" value="<?= e((string) $pref['titulo']) ?>"></label>
    <label>Data da coleta <input type="date" name="data_coleta" max="<?= e($hoje) ?>" value="<?= e((string) $pref['data']) ?>" required></label>
    <label>Laboratório <input name="laboratorio" maxlength="120"></label>
    <div><button class="botao"><?= $laudo ? 'Confirmar e salvar' : 'Registrar exame' ?></button></div>
  </form>
  <?php if ($laudo): ?>
  <form method="post" action="<?= e(url('casos/' . $caso['id'] . '/laudo/descartar')) ?>"><?= csrf_campo() ?><button class="botao secundario">Cancelar leitura</button></form>
  <?php endif; ?>
  </div>
  </div>
  <?php endif; ?>
</section>

<section id="parcerias" class="cartao painel" role="tabpanel">
  <h2>Parcerias</h2>
  <p class="nota">O sistema nunca contata a parceria nem revela o diagnóstico da gestante. A abordagem é da equipe.</p>
  <?php foreach ($parcerias as $p): ?>
    <form method="post" action="<?= e(url('casos/' . $caso['id'] . '/parcerias/' . $p['id'])) ?>" class="form grade parceria caixa-form">
      <?= csrf_campo() ?>
      <h3><?= e($p['rotulo']) ?><span class="sub"> · última exposição <?= e(data_br($p['data_ultima_exposicao'])) ?></span></h3>
      <label>Situação <select name="situacao"<?= $ativo ? '' : ' disabled' ?>><?= $opts($sitP, $p['situacao']) ?></select></label>
      <label>Comunicação <select name="autorizacao"<?= $ativo ? '' : ' disabled' ?>><?= $opts($autP, $p['autorizacao_comunicacao']) ?></select></label>
      <?php if ($ativo): ?><div><button class="botao secundario">Salvar</button></div><?php endif; ?>
    </form>
  <?php endforeach; ?>
  <?php if ($ativo): ?>
  <details>
    <summary>Adicionar parceria</summary>
    <form method="post" action="<?= e(url('casos/' . $caso['id'] . '/parcerias')) ?>" class="form grade">
      <?= csrf_campo() ?>
      <label>Última exposição <input type="date" name="data_ultima_exposicao" max="<?= e($hoje) ?>"></label>
      <label>Situação <select name="situacao"><?= $opts($sitP) ?></select></label>
      <label>Comunicação <select name="autorizacao"><?= $opts($autP, 'nao_informada') ?></select></label>
      <label>Observação <input name="observacao" maxlength="255"></label>
      <div><button class="botao">Adicionar</button></div>
    </form>
  </details>
  <?php endif; ?>
</section>

<section id="avaliacao" class="cartao painel" role="tabpanel">
  <h2>Avaliação clínica</h2>
  <div class="duas-colunas">
  <div class="historico">
  <?php if ($avaliacoes === []): ?><p>Nenhuma avaliação registrada.</p><?php endif; ?>
  <ul class="lista linha-tempo">
    <?php foreach ($avaliacoes as $a): ?>
      <li><span><?= e(data_br($a['data_avaliacao'])) ?> · <?= e($sitA[$a['situacao']]) ?></span><?php if ($a['observacao']): ?><span class="sub"><?= e($a['observacao']) ?></span><?php endif; ?></li>
    <?php endforeach; ?>
  </ul>
  </div>
  <?php if ($ativo): ?>
  <form method="post" action="<?= e(url('casos/' . $caso['id'] . '/avaliacoes')) ?>" class="form grade caixa-form">
    <h3>Registrar avaliação</h3>
    <?= csrf_campo() ?>
    <label>Data <input type="date" name="data_avaliacao" max="<?= e($hoje) ?>" value="<?= e($hoje) ?>" required></label>
    <label>Situação <select name="situacao"><?= $opts($sitA) ?></select></label>
    <label class="largo">Observação <input name="observacao" maxlength="1000"></label>
    <div><button class="botao">Registrar avaliação</button></div>
  </form>
  <?php endif; ?>
  </div>
</section>
<?php if ($ativo): ?>
<section id="encerramento" class="cartao painel" role="tabpanel">
  <h2>Encerrar acompanhamento gestacional</h2>
  <p class="nota">O encerramento não significa cura. No parto, o sistema calcula a adequação do tratamento e você confirma ou ajusta, com justificativa. Faltando informação, o resultado é "indeterminado".</p>
  <form method="post" action="<?= e(url('casos/' . $caso['id'] . '/encerramento')) ?>" class="form grade caixa-form">
    <?= csrf_campo() ?>
    <label>Tipo <select name="tipo"><?= $opts($encN) ?></select></label>
    <label>Data (do parto, se for o caso) <input type="date" name="data" max="<?= e($hoje) ?>" required></label>
    <label>Destino ou justificativa (transferência e perda de seguimento) <input name="detalhe" maxlength="255"></label>
    <label>Adequação (só no parto) <select name="confirmacao"><option value="calculo">Usar o cálculo do sistema</option><?= $opts(['adequado' => 'Adequado', 'inadequado' => 'Inadequado', 'indeterminado' => 'Indeterminado']) ?></select></label>
    <label class="largo">Justificativa profissional (obrigatória se diferente do cálculo) <input name="justificativa" maxlength="1000"></label>
    <div><button class="botao secundario">Encerrar acompanhamento</button></div>
  </form>
</section>
<?php endif; ?>
</div>
