<?php /** @var list<array> $pendencias @var int $totalCasos */
$porPrio = [];
foreach ($pendencias as $p) { $porPrio[$p['prioridade']][] = $p; }
$clinicos = count(array_filter($pendencias, fn ($p) => $p['categoria'] === 'Clínico'));
?>
<header class="cabecalho">
  <div>
    <h1>Radar do dia</h1>
    <p class="sub"><?= e(date('d/m/Y')) ?> · <?= count($pendencias) ?> pendências · <?= $totalCasos ?> casos ativos</p>
  </div>
  <a class="botao" href="<?= e(url('gestantes/nova')) ?>">Nova gestante</a>
</header>
<div class="contadores">
  <div class="contador clinico"><span class="num"><?= $clinicos ?></span><span>Pendências clínicas</span></div>
  <div class="contador operacional"><span class="num"><?= count($pendencias) - $clinicos ?></span><span>Pendências operacionais</span></div>
  <div class="contador neutro"><span class="num"><?= $totalCasos ?></span><span>Casos ativos na UBS</span></div>
</div>
<?php if ($pendencias === []): ?><p class="mensagem info">Nenhuma pendência hoje.</p><?php endif; ?>
<?php foreach ([1 => 'Prioridade 1 · agir hoje', 2 => 'Prioridade 2 · tratamento', 3 => 'Prioridade 3 · acompanhar'] as $n => $rotulo): if (empty($porPrio[$n])) continue; ?>
<section class="grupo">
  <h2><span class="ponto p<?= $n ?>" aria-hidden="true"></span><?= e($rotulo) ?> <span class="contagem"><?= count($porPrio[$n]) ?></span></h2>
  <div class="cartoes">
  <?php foreach ($porPrio[$n] as $p): ?>
    <article class="pendencia p<?= $n ?><?= $p['categoria'] === 'Clínico' ? ' clinica' : '' ?>">
      <div class="pend-topo"><span class="prio p<?= $n ?>">P<?= $n ?></span><span class="cat"><?= e($p['categoria']) ?></span></div>
      <h3><?= e($p['titulo']) ?></h3>
      <p><?= e($p['detalhe']) ?></p>
      <p class="quem"><?= e($p['ident']) ?> · <?= e($p['nome']) ?> · DPP <?= e(data_br($p['dpp'])) ?></p>
      <a href="<?= e(url('casos/' . $p['caso_id'])) ?>">Abrir ficha →</a>
    </article>
  <?php endforeach; ?>
  </div>
</section>
<?php endforeach; ?>
