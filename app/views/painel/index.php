<?php /** @var list<array> $porUbs */ ?>
<header class="cabecalho">
  <div>
    <h1>Painel da gestão</h1>
    <p class="sub">Sem nomes nem identificadores de gestantes</p>
  </div>
</header>
<p class="mensagem info">Versão base: os 6 indicadores entram com o painel completo (RF32).</p>
<div class="tabela-caixa">
<table class="tabela">
  <thead><tr><th scope="col" class="w50">UBS</th><th scope="col" class="w25">Casos ativos</th><th scope="col" class="w25">Casos encerrados</th></tr></thead>
  <tbody>
  <?php foreach ($porUbs as $u): ?>
    <tr><th scope="row"><?= e($u['nome']) ?></th><td><?= (int) $u['ativos'] ?></td><td><?= (int) $u['encerrados'] ?></td></tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
