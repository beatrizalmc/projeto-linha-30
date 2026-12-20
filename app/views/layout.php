<?php
/** @var string $conteudo @var string $tituloPagina @var array|null $usuario */
$atual = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$ativo = static fn (string $p): string => str_contains($atual, $p) ? ' aria-current="page"' : '';
$icone = static fn (string $d): string => '<svg class="icone" viewBox="0 0 24 24" aria-hidden="true">' . $d . '</svg>';
$ic = [
    'radar' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4.5"/><path d="M12 12l6.4-6.4"/>',
    'nova'  => '<circle cx="10" cy="8" r="4"/><path d="M3 20c0-3.6 3.1-6 7-6 1.4 0 2.7.3 3.8.9"/><path d="M18 14v6M15 17h6"/>',
    'painel'=> '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
    'sair'  => '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/><path d="M10 16l-4-4 4-4M6 12h10"/>',
];
$iniciais = $usuario ? mb_strtoupper(mb_substr($usuario['nome'], 0, 1)) : '';
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($tituloPagina) ?> · Linha 30</title>
<link rel="preload" href="<?= e(url('assets/fonts/inter-latin.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
<script src="<?= e(asset('assets/js/app.js')) ?>" defer></script>
</head>
<body>
<a class="pular" href="#conteudo">Pular para o conteúdo</a>
<div class="app">
  <aside class="lateral">
    <div class="marca">
      <svg class="logo" viewBox="0 0 40 40" aria-hidden="true"><rect width="40" height="40" rx="10"/><path d="M8 13l8 6 7-3 9 11"/><circle cx="32" cy="27" r="2.6"/></svg>
      <div><span class="marca-nome">Linha 30</span><span class="marca-sub"><?= e($usuario['ubs_nome'] ?? 'Município fictício') ?></span></div>
    </div>
    <?php if ($usuario !== null): ?>
    <nav aria-label="Menu principal" class="menu">
      <?php if ($usuario['perfil'] === 'enfermeira'): ?>
        <a href="<?= e(url('radar')) ?>"<?= $ativo('/radar') ?>><?= $icone($ic['radar']) ?>Radar do dia</a>
        <a href="<?= e(url('gestantes/nova')) ?>"<?= $ativo('/gestantes') ?>><?= $icone($ic['nova']) ?>Nova gestante</a>
      <?php else: ?>
        <a href="<?= e(url('painel')) ?>"<?= $ativo('/painel') ?>><?= $icone($ic['painel']) ?>Painel da gestão</a>
      <?php endif; ?>
    </nav>
    <div class="usuario">
      <span class="avatar" aria-hidden="true"><?= e($iniciais) ?></span>
      <div class="usuario-nome"><span><?= e($usuario['nome']) ?></span><span class="sub"><?= $usuario['perfil'] === 'gestora' ? 'Gestora' : 'Enfermeira' ?></span></div>
      <form method="post" action="<?= e(url('sair')) ?>">
        <?= csrf_campo() ?>
        <button type="submit" class="botao-icone" title="Sair" aria-label="Sair"><?= $icone($ic['sair']) ?></button>
      </form>
    </div>
    <?php endif; ?>
  </aside>
  <div class="principal">
    <main id="conteudo" class="rolagem" tabindex="-1">
      <div class="conteudo"><?= $conteudo ?></div>
    </main>
    <footer class="rodape"><strong>Dados fictícios</strong> · Não substitui avaliação profissional</footer>
  </div>
</div>
</body>
</html>
