<?php /** @var string $conteudo @var string $tituloPagina */ ?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($tituloPagina) ?> · Linha 30</title>
<link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
<link rel="preload" href="<?= e(url('assets/fonts/inter-latin.woff2')) ?>" as="font" type="font/woff2" crossorigin>
</head>
<body class="publico">
<main id="conteudo" class="publico-centro">
  <?= $conteudo ?>
</main>
<footer class="rodape">Dados fictícios · Não substitui avaliação profissional</footer>
</body>
</html>
