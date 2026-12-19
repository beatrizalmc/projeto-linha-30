<?php /** @var ?string $erro */ ?>
<header class="cabecalho"><div><h1>Nova gestante</h1><p class="sub">Um único teste reagente basta para abrir o caso e iniciar o tratamento.</p></div></header>
<?php if ($erro): ?><p class="mensagem erro" role="alert"><?= e($erro) ?></p><?php endif; ?>
<form method="post" action="<?= e(url('gestantes')) ?>" class="cartao form-grade">
  <?= csrf_campo() ?>
  <fieldset><legend>Gestante (dados fictícios)</legend>
    <label>Nome <input name="nome" required maxlength="120"></label>
    <label>Data de nascimento <input type="date" name="data_nascimento" required></label>
    <label>Telefone <input name="telefone" maxlength="30"></label>
  </fieldset>
  <fieldset><legend>Idade gestacional</legend>
    <label>Referência <select name="ig_ref_tipo"><option value="DUM">DUM</option><option value="USG">Ultrassonografia</option></select></label>
    <label>Data da referência <input type="date" name="ig_ref_data" required></label>
    <label>IG na ultrassonografia (semanas) <input type="number" name="ig_ref_semanas" min="0" max="42" value="0"></label>
    <label>e dias <input type="number" name="ig_ref_dias" min="0" max="6" value="0"></label>
  </fieldset>
  <fieldset><legend>Teste inicial reagente</legend>
    <label>Teste <select name="teste_tipo">
      <option value="teste_rapido_treponemico">Teste rápido treponêmico</option><option value="vdrl">VDRL</option><option value="rpr">RPR</option>
      <option value="fta_abs">FTA-Abs</option><option value="tpha_tppa">TPHA/TPPA</option></select></label>
    <label>Titulação (só VDRL/RPR), 1: <input type="number" name="teste_titulo" min="1" max="2048"></label>
    <label>Data da coleta <input type="date" name="teste_data" required></label>
    <label>Local <input name="teste_local" maxlength="120"></label>
  </fieldset>
  <fieldset><legend>Classificação clínica</legend>
    <label>Informada pela profissional <select name="classificacao">
      <option value="pendente">Pendente</option><option value="recente">Recente</option><option value="tardia">Tardia ou de duração ignorada</option></select></label>
  </fieldset>
  <div><button type="submit" class="botao">Abrir caso</button></div>
</form>
