<?php /** @var ?string $erro @var ?string $aviso @var string $email */ ?>
<section class="cartao login">
  <h1>Linha 30</h1>
  <p class="sub">Acompanhamento da sífilis na gestação, para equipes de UBS.</p>
  <?php if ($aviso): ?><p class="mensagem info" role="status"><?= e($aviso) ?></p><?php endif; ?>
  <?php if ($erro): ?><p class="mensagem erro" role="alert"><?= e($erro) ?></p><?php endif; ?>
  <form method="post" action="<?= e(url('login')) ?>" class="form">
    <?= csrf_campo() ?>
    <label for="email">E-mail</label>
    <input id="email" name="email" type="email" autocomplete="username" required value="<?= e($email) ?>">
    <label for="senha">Senha</label>
    <input id="senha" name="senha" type="password" autocomplete="current-password" required>
    <button type="submit" class="botao">Entrar</button>
  </form>
  <p class="nota">Ambiente de demonstração com dados fictícios.</p>
</section>
