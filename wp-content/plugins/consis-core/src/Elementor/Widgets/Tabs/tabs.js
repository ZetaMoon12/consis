/**
 * Pestañas accesibles (patrón WAI-ARIA tabs): clic, flechas, Inicio y Fin.
 * Delegación en el documento: funciona con widgets re-renderizados por Elementor.
 */
function select(tab, focus = false) {
  const list = tab.closest('[role="tablist"]');
  const root = tab.closest('[data-consis-tabs]');
  if (!list || !root) return;

  list.querySelectorAll('[role="tab"]').forEach((t) => {
    const on = t === tab;
    t.setAttribute('aria-selected', String(on));
    t.tabIndex = on ? 0 : -1;
    const panel = document.getElementById(t.getAttribute('aria-controls'));
    if (panel) panel.hidden = !on;
  });

  if (focus) tab.focus();
}

document.addEventListener('click', (e) => {
  const tab = e.target.closest?.('[data-consis-tabs] [role="tab"]');
  if (tab) select(tab);
});

document.addEventListener('keydown', (e) => {
  const tab = e.target.closest?.('[data-consis-tabs] [role="tab"]');
  if (!tab || !['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(e.key)) return;

  const tabs = [...tab.closest('[role="tablist"]').querySelectorAll('[role="tab"]')];
  const i = tabs.indexOf(tab);
  const next = {
    ArrowRight: tabs[(i + 1) % tabs.length],
    ArrowLeft: tabs[(i - 1 + tabs.length) % tabs.length],
    Home: tabs[0],
    End: tabs[tabs.length - 1],
  }[e.key];

  e.preventDefault();
  select(next, true);
});
