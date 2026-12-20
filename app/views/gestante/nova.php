<?php /** @var ?string $erro */ ?>
<a class="voltar" href="<?= e(url('radar')) ?>">← Radar do dia</a>
<header class="cabecalho"><div><h1>Nova gestante</h1><p class="sub">Um único teste reagente basta para abrir o caso e iniciar o tratamento. Use apenas dados fictícios.</p></div></header>
<?php if ($erro): ?><p class="mensagem erro" role="alert"><?= e($erro) ?></p><?php endif; ?>
<form method="post" action="<?= e(url('gestantes')) ?>" class="cadastro">
  <?= csrf_campo() ?>
  <fieldset class="etapa">
    <legend><span class="passo">1</span>Identificação</legend>
    <p class="nota">Dados fictícios: não use nome, CPF ou telefone de pessoas reais.</p>
    <div class="campos">
      <label class="largo">Nome <input name="nome" required maxlength="120"></label>
      <label>Data de nascimento <input type="date" name="data_nascimento" required></label>
      <label>Telefone <input name="telefone" maxlength="30"></label>
    </div>
  </fieldset>
  <fieldset class="etapa">
    <legend><span class="passo">2</span>Idade gestacional</legend>
    <p class="nota">A DPP é calculada pelo sistema. Na ultrassonografia, informe a IG do exame.</p>
    <div class="campos">
      <label>Referência <select name="ig_ref_tipo"><option value="DUM">DUM</option><option value="USG">Ultrassonografia</option></select></label>
      <label>Data da referência <input type="date" name="ig_ref_data" required></label>
      <label>IG na ultrassonografia (semanas) <input type="number" name="ig_ref_semanas" min="0" max="42" value="0"></label>
      <label>e dias <input type="number" name="ig_ref_dias" min="0" max="6" value="0"></label>
    </div>
  </fieldset>
  <fieldset class="etapa">
    <legend><span class="passo">3</span>Teste inicial reagente</legend>
    <div class="campos">
      <label>Teste <select name="teste_tipo">
        <option value="teste_rapido_treponemico">Teste rápido treponêmico</option><option value="vdrl">VDRL</option><option value="rpr">RPR</option>
        <option value="fta_abs">FTA-Abs</option><option value="tpha_tppa">TPHA/TPPA</option></select></label>
      <label>Titulação (só VDRL/RPR), 1: <input type="number" name="teste_titulo" min="1" max="2048"></label>
      <label>Data da coleta <input type="date" name="teste_data" required></label>
      <label>Local <input name="teste_local" maxlength="120"></label>
    </div>
  </fieldset>
  <fieldset class="etapa">
    <legend><span class="passo">4</span>Classificação clínica</legend>
    <p class="nota">Define o esquema previsto: recente, 1 dose; tardia ou de duração ignorada, 3 doses. Se ainda não houver avaliação, deixe pendente.</p>
    <div class="campos">
      <label>Informada pela profissional <select name="classificacao">
        <option value="pendente">Pendente</option><option value="recente">Recente</option><option value="tardia">Tardia ou de duração ignorada</option></select></label>
    </div>
  </fieldset>
  <div class="barra-acoes">
    <a class="botao secundario" href="<?= e(url('radar')) ?>">Cancelar</a>
    <button type="submit" class="botao">Abrir caso</button>
  </div>
</form>
