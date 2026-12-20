<?php /** @var ?string $erro @var ?string $aviso @var string $email */ ?>
<div class="login-tela">
  <section class="login-marca">
    <svg class="logo" viewBox="0 0 40 40" aria-hidden="true"><rect width="40" height="40" rx="10"/><path d="M8 13l8 6 7-3 9 11"/><circle cx="32" cy="27" r="2.6"/></svg>
    <h2>Linha 30</h2>
    <p>Acompanhamento da sífilis na gestação para equipes de UBS: doses, exames de controle, parcerias e encerramento no parto, em um só lugar.</p>
    <ul>
      <li>Radar diário de pendências</li>
      <li>Leitura de laudo com IA, sempre conferida pela profissional</li>
      <li>Cálculo da adequação do tratamento no parto</li>
    </ul>
  </section>
  <section class="login">
    <h1>Entrar</h1>
    <p class="sub">Use sua conta da equipe.</p>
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
</div>
