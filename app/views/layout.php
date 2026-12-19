<?php
/** @var string $conteudo @var string $tituloPagina @var array|null $usuario */
$atual = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$ativo = static fn (string $p): string => str_contains($atual, $p) ? ' aria-current="page"' : '';
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($tituloPagina) ?> · Linha 30</title>
<link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head>
<body>
<a class="pular" href="#conteudo">Pular para o conteúdo</a>
<div class="app">
  <aside class="lateral">
    <div class="marca">
      <span class="marca-nome">Linha 30</span>
      <span class="marca-sub"><?= e($usuario['ubs_nome'] ?? 'Município fictício') ?></span>
    </div>
    <?php if ($usuario !== null): ?>
    <nav aria-label="Menu principal" class="menu">
      <?php if ($usuario['perfil'] === 'enfermeira'): ?>
        <a href="<?= e(url('radar')) ?>"<?= $ativo('/radar') ?>>Radar do dia</a>
        <a href="<?= e(url('gestantes/nova')) ?>"<?= $ativo('/gestantes') ?>>Nova gestante</a>
      <?php else: ?>
        <a href="<?= e(url('painel')) ?>"<?= $ativo('/painel') ?>>Painel da gestão</a>
      <?php endif; ?>
    </nav>
    <div class="usuario">
      <span><?= e($usuario['nome']) ?></span>
      <span class="sub"><?= $usuario['perfil'] === 'gestora' ? 'Gestora' : 'Enfermeira' ?></span>
      <form method="post" action="<?= e(url('sair')) ?>">
        <?= csrf_campo() ?>
        <button type="submit" class="botao secundario">Sair</button>
      </form>
    </div>
    <?php endif; ?>
  </aside>
  <main id="conteudo" class="conteudo">
    <?= $conteudo ?>
  </main>
</div>
<footer class="rodape">Dados fictícios · Não substitui avaliação profissional</footer>
</body>
</html>
