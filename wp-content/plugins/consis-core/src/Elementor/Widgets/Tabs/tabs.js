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

// Recorrido automático opcional (data-autoplay en ms): una sola pasada de la
// primera a la última pestaña cuando el widget entra en pantalla. Se pausa con
// el cursor encima y se cancela para siempre con cualquier interacción. Nunca
// mueve el foco y no arranca con reduced-motion ni en móvil si está apagado.
const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');

function autoplay(root) {
  const interval = Number(root.dataset.autoplay);
  const tabs = [...root.querySelectorAll('[role="tab"]')];
  if (!interval || tabs.length < 2 || reduced.matches) return;
  if (root.dataset.motionMobile === 'off' && window.matchMedia('(max-width: 767px)').matches) return;

  let index = 0;
  let timer = 0;
  let visible = false;
  let hovered = false;
  let stopped = false;
  let disposed = false;
  let io = null;

  const stop = () => {
    stopped = true;
    clearTimeout(timer);
  };
  // Raíz fuera del DOM (Elementor re-renderizó el widget): libera timer, observer y listener global.
  const dispose = () => {
    if (disposed) return;
    disposed = true;
    clearTimeout(timer);
    io?.disconnect();
    document.removeEventListener('visibilitychange', schedule);
  };
  function schedule() {
    if (disposed) return;
    if (!root.isConnected) {
      dispose();
      return;
    }
    clearTimeout(timer);
    if (stopped || !visible || hovered || document.hidden || index >= tabs.length - 1) return;
    timer = setTimeout(() => {
      index += 1;
      select(tabs[index]);
      schedule();
    }, interval);
  }

  ['click', 'keydown', 'focusin', 'touchstart'].forEach((type) => root.addEventListener(type, stop, { passive: true }));
  root.addEventListener('pointerenter', (e) => {
    if (e.pointerType === 'mouse') {
      hovered = true;
      clearTimeout(timer);
    }
  });
  root.addEventListener('pointerleave', () => {
    hovered = false;
    schedule();
  });
  document.addEventListener('visibilitychange', schedule);
  io = new IntersectionObserver(([entry]) => {
    visible = entry.isIntersecting;
    schedule();
  }, { threshold: 0.4 });
  io.observe(root);
}

const initAutoplay = (scope = document) => scope.querySelectorAll?.('[data-consis-tabs][data-autoplay]').forEach((root) => {
  if (root.dataset.autoplayReady) return;
  root.dataset.autoplayReady = '1';
  autoplay(root);
});

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => initAutoplay());
else initAutoplay();
window.addEventListener('elementor/frontend/init', () => {
  window.elementorFrontend?.hooks?.addAction('frontend/element_ready/consis-tabs.default', ($el) => initAutoplay($el[0]));
});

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
