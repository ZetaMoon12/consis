/**
 * Líneas de negocio: un panel activo a la vez (clic, puntero o teclado).
 * Delegación en el documento para funcionar dentro del editor de Elementor.
 *
 * Rotación automática opcional (data-autoplay en ms): al entrar en pantalla el
 * panel activo pasa al siguiente (una vuelta y vuelve al primero), con la misma función de activación
 * que el clic. Se pausa con el puntero encima, el foco dentro, fuera de pantalla
 * o con la pestaña oculta, y se cancela para siempre con clic, tecla, toque o
 * activar un panel con el puntero. Solo desde 768px (en el acordeón vertical de
 * móvil no rota); no arranca con reduced-motion ni en el editor. Nunca mueve el foco.
 */
const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
const HOVER = window.matchMedia('(hover: hover) and (pointer: fine) and (min-width: 768px)');
const WIDE = window.matchMedia('(min-width: 768px)');

function activate(item) {
  const root = item.closest('[data-consis-lines]');
  if (!root || item.classList.contains('is-active')) return;

  root.querySelectorAll('.c-lines__item').forEach((el) => {
    const on = el === item;
    el.classList.toggle('is-active', on);
    el.querySelector('.c-lines__toggle')?.setAttribute('aria-expanded', String(on));
  });
}

function autoplay(root) {
  const interval = Number(root.dataset.autoplay);
  const items = [...root.querySelectorAll('.c-lines__item')];
  // En el editor de Elementor no rota: cambiar de panel solo estorba al editar.
  if (!interval || items.length < 2 || reduced.matches || document.body.classList.contains('elementor-editor-active')) return;

  let timer = 0;
  let visible = false;
  let hovered = false;
  let focused = false;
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
    WIDE.removeEventListener('change', schedule);
  };
  function schedule() {
    if (disposed) return;
    if (!root.isConnected) {
      dispose();
      return;
    }
    clearTimeout(timer);
    // Por debajo de 768px es un acordeón vertical: abrir paneles solos movería el contenido mientras se lee.
    if (stopped || !visible || hovered || focused || document.hidden || !WIDE.matches) return;
    timer = setTimeout(() => {
      const current = items.findIndex((el) => el.classList.contains('is-active'));
      const next = (current + 1) % items.length;
      activate(items[next]);
      // Una sola vuelta (WCAG 2.2.2): al volver al primero se detiene.
      if (next === 0) stop();
      else schedule();
    }, interval);
  }

  ['click', 'keydown', 'touchstart'].forEach((type) => root.addEventListener(type, stop, { passive: true }));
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
  // Activar con el puntero (modo "hover") es una interacción: cancela la rotación.
  root.addEventListener('pointerover', (e) => {
    if (e.pointerType === 'mouse' && HOVER.matches && root.dataset.trigger === 'hover') stop();
  });
  root.addEventListener('focusin', () => {
    focused = true;
    clearTimeout(timer);
  });
  root.addEventListener('focusout', () => {
    focused = false;
    schedule();
  });
  document.addEventListener('visibilitychange', schedule);
  WIDE.addEventListener('change', schedule);
  io =new IntersectionObserver(([entry]) => {
    visible = entry.isIntersecting;
    schedule();
  }, { threshold: 0.4 });
  io.observe(root);
}

const initAutoplay = (scope = document) => scope.querySelectorAll?.('[data-consis-lines][data-autoplay]').forEach((root) => {
  if (root.dataset.autoplayReady) return;
  root.dataset.autoplayReady = '1';
  autoplay(root);
});

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => initAutoplay());
else initAutoplay();
window.addEventListener('elementor/frontend/init', () => {
  window.elementorFrontend?.hooks?.addAction('frontend/element_ready/consis-business-lines.default', ($el) => initAutoplay($el[0]));
});

document.addEventListener('click', (e) => {
  const toggle = e.target.closest?.('[data-consis-lines] .c-lines__toggle');
  if (toggle) activate(toggle.closest('.c-lines__item'));
});

document.addEventListener('pointerover', (e) => {
  if (!HOVER.matches) return;
  const item = e.target.closest?.('[data-consis-lines][data-trigger="hover"] .c-lines__item');
  if (item) activate(item);
});

document.addEventListener('focusin', (e) => {
  const toggle = e.target.closest?.('[data-consis-lines] .c-lines__toggle');
  if (toggle && HOVER.matches) activate(toggle.closest('.c-lines__item'));
});
