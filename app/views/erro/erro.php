<?php /** @var string $titulo @var string $mensagem @var int $codigo */ ?>
<section class="cartao">
  <h1><?= e($titulo) ?></h1>
  <p><?= e($mensagem) ?></p>
  <p><a href="<?= e(url('')) ?>">Voltar ao início</a></p>
</section>
