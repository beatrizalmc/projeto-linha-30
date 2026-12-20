// Abas da ficha do caso. Sem JavaScript, todas as seções aparecem uma abaixo da outra.
document.addEventListener('DOMContentLoaded', () => {
  const lista = document.querySelector('[data-abas]');
  if (!lista) return;
  const abas = [...lista.querySelectorAll('[role="tab"]')];
  const paineis = abas.map((a) => document.getElementById(a.getAttribute('aria-controls')));

  const mostrar = (id, foco) => {
    abas.forEach((a, i) => {
      const ativo = a.getAttribute('aria-controls') === id;
      a.setAttribute('aria-selected', ativo ? 'true' : 'false');
      a.tabIndex = ativo ? 0 : -1;
      paineis[i].hidden = !ativo;
      if (ativo && foco) a.focus();
    });
  };

  const inicial = location.hash.slice(1);
  mostrar(paineis.some((p) => p.id === inicial) ? inicial : paineis[0].id, false);

  abas.forEach((a, i) => {
    a.addEventListener('click', (ev) => {
      ev.preventDefault();
      const id = a.getAttribute('aria-controls');
      history.replaceState(null, '', '#' + id);
      mostrar(id, false);
    });
    a.addEventListener('keydown', (ev) => {
      const passo = { ArrowRight: 1, ArrowLeft: -1 }[ev.key];
      if (!passo) return;
      ev.preventDefault();
      const prox = abas[(i + passo + abas.length) % abas.length];
      history.replaceState(null, '', '#' + prox.getAttribute('aria-controls'));
      mostrar(prox.getAttribute('aria-controls'), true);
    });
  });
});
