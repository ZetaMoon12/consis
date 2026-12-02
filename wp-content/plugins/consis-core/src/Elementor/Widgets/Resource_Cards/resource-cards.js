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

/**
 * Carrusel apilado 3D (layout stack3d): la tarjeta activa al frente y las vecinas detrás. Cada
 * tarjeta lleva data-pos (0 activa, ±1 vecinas, ±2… ocultas); el CSS hace la transición 3D.
 * Bucle infinito con 3 o más tarjetas. Flechas, teclado (←/→), arrastre/swipe y clic en una
 * vecina. Sin autoplay. Con prefers-reduced-motion el CSS quita la transición (cambio directo).
 */
function setupStack(root) {
  if (root.dataset.ready) return;
  const items = [...root.querySelectorAll('.c-res__item')];
  const n = items.length;
  if (!n) return;
  root.dataset.ready = '1';

  const loop = n >= 3;
  const stage = root.querySelector('.c-res__stage');
  const status = root.querySelector('.c-res__sr');
  const prevBtn = root.querySelector('[data-res-dir="-1"]');
  const nextBtn = root.querySelector('[data-res-dir="1"]');
  let active = Math.min(Math.max(Number(root.dataset.resStack) || 0, 0), n - 1);

  const posOf = (i) => {
    let d = i - active;
    if (!loop) return d;
    d = ((d % n) + n) % n;
    return d > n / 2 ? d - n : d;
  };

  const render = (announce) => {
    items.forEach((el, i) => {
      const pos = posOf(i);
      el.dataset.pos = String(pos);
      const current = pos === 0;
      if (current) el.removeAttribute('aria-hidden');
      else el.setAttribute('aria-hidden', 'true');
      const link = el.querySelector('.c-res__link');
      if (link) link.tabIndex = current ? 0 : -1;
    });
    if (!loop) {
      if (prevBtn) prevBtn.disabled = active === 0;
      if (nextBtn) nextBtn.disabled = active === n - 1;
    }
    if (announce && status) {
      const title = items[active].querySelector('.c-res__title')?.textContent?.trim() || '';
      status.textContent = `${active + 1} / ${n}: ${title}`;
    }
  };

  const goTo = (i, announce = true) => {
    const next = loop ? ((i % n) + n) % n : Math.min(Math.max(i, 0), n - 1);
    if (next === active) return;
    active = next;
    render(announce);
  };
  const step = (dir) => goTo(active + dir);

  prevBtn?.addEventListener('click', () => step(-1));
  nextBtn?.addEventListener('click', () => step(1));

  root.addEventListener('keydown', (e) => {
    if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
    e.preventDefault();
    step(e.key === 'ArrowRight' ? 1 : -1);
  });

  // Arrastre / swipe (pointer events; touch-action: pan-y deja pasar el scroll vertical).
  let startX = null;
  let startY = 0;
  let dragged = false;
  stage?.addEventListener('pointerdown', (e) => {
    if (e.pointerType === 'mouse' && e.button !== 0) return;
    startX = e.clientX;
    startY = e.clientY;
    dragged = false;
  });
  const end = (e) => {
    if (startX === null) return;
    const dx = e.clientX - startX;
    const dy = e.clientY - startY;
    startX = null;
    if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) {
      dragged = true;
      step(dx < 0 ? 1 : -1);
    }
  };
  window.addEventListener('pointerup', end);
  window.addEventListener('pointercancel', () => { startX = null; });

  // Clic en una vecina: la trae al frente en vez de navegar; tras un arrastre no se sigue el enlace.
  root.addEventListener('click', (e) => {
    const item = e.target.closest?.('.c-res__item');
    if (dragged) {
      dragged = false;
      e.preventDefault();
      return;
    }
    if (!item || !stage?.contains(item)) return;
    const pos = Number(item.dataset.pos);
    if (pos === 0) return;
    e.preventDefault();
    if (Math.abs(pos) === 1) goTo(items.indexOf(item));
  });

  render(false);
}

const init = (scope = document) => {
  scope.querySelectorAll?.('[data-res-cycle]').forEach(setup);
  scope.querySelectorAll?.('[data-res-stack]').forEach(setupStack);
};

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => init());
else init();

window.addEventListener('elementor/frontend/init', () => {
  window.elementorFrontend?.hooks?.addAction('frontend/element_ready/consis-resource-cards.default', ($el) => init($el[0]));
});
