/**
 * Tarjetas de recursos, mosaicos con resaltado secuencial (diseño AE): cada
 * mosaico se tiñe de su color (el CSS hace el fundido) de uno en uno y en bucle.
 * Se detiene fuera de pantalla, con el foco dentro, con prefers-reduced-motion
 * y en móvil si la animación móvil está desactivada (data-motion-mobile="off").
 * Un botón de pausa (WCAG 2.2.2) lo detiene y reanuda.
 */
import { addPauseToggle } from '../../../../assets/src/shared/pause-toggle.js';

const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
const mobileMq = window.matchMedia('(max-width: 767px)');

const LIT_MS = 567 + 1000; // fundido de entrada + mantenido; el CSS apaga en 600 ms.

function setup(root) {
  if (root.dataset.ready) return;
  const step = Number(root.dataset.resCycle);
  if (!step) return;
  root.dataset.ready = '1';

  const items = [...root.querySelectorAll('.c-res__item')];
  if (items.length < 2) return;

  // Temporizadores pendientes por id; los ya ejecutados se podan.
  const timers = new Set();
  let visible = false;
  let focused = false;
  let userPaused = false;
  let toggle = null;
  let io = null;
  let disposed = false;

  const later = (fn, ms) => {
    const id = setTimeout(() => {
      timers.delete(id);
      fn();
    }, ms);
    timers.add(id);
  };

  const stop = () => {
    timers.forEach(clearTimeout);
    timers.clear();
    items.forEach((el) => el.classList.remove('is-lit'));
  };

  const dispose = () => {
    if (disposed) return;
    disposed = true;
    stop();
    io?.disconnect();
    toggle?.destroy();
    reduced.removeEventListener?.('change', sync);
    mobileMq.removeEventListener?.('change', sync);
  };

  const cycle = () => {
    if (!root.isConnected) {
      dispose();
      return;
    }
    items.forEach((el, i) => {
      later(() => el.classList.add('is-lit'), i * step);
      later(() => el.classList.remove('is-lit'), i * step + LIT_MS);
    });
    later(cycle, items.length * step);
  };

  const still = () => reduced.matches || (root.dataset.motionMobile === 'off' && mobileMq.matches);

  function sync() {
    if (disposed) return;
    if (!root.isConnected) {
      dispose();
      return;
    }
    stop();
    if (toggle) toggle.button.hidden = still();
    if (visible && !focused && !userPaused && !still()) later(cycle, 400);
  }

  io = new IntersectionObserver(([entry]) => {
    visible = entry.isIntersecting;
    sync();
  }, { threshold: 0.2 });
  io.observe(root);

  // Botón de pausa tras la rejilla de mosaicos (solo visible si la animación aplica).
  toggle = addPauseToggle({
    target: root.querySelector('.c-res__grid') || items[items.length - 1],
    onChange: (paused) => {
      userPaused = paused;
      sync();
    },
  });
  toggle.button.classList.add('c-pause--block');
  toggle.button.hidden = still();

  root.addEventListener('focusin', (e) => {
    if (e.target.closest?.('.c-pause')) return;
    focused = true;
    sync();
  });
  root.addEventListener('focusout', () => {
    focused = false;
    sync();
  });
  reduced.addEventListener?.('change', sync);
  mobileMq.addEventListener?.('change', sync);
}

const init = (scope = document) => scope.querySelectorAll?.('[data-res-cycle]').forEach(setup);

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => init());
else init();

window.addEventListener('elementor/frontend/init', () => {
  window.elementorFrontend?.hooks?.addAction('frontend/element_ready/consis-resource-cards.default', ($el) => init($el[0]));
});
