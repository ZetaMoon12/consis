/**
 * Steps animado.
 *  - Bolas CSS por la línea vertical (lista): la animación arranca al entrar en pantalla y se pausa
 *    al salir. Con prefers-reduced-motion el CSS oculta las bolas. El alto de su recorrido
 *    (--steps-run, del primer al último icono) lo mide este script.
 *  - Caminos (AE SERVICIO #51/#52, circulos #30, PELOTA #28): 2x2 / zigzag = serpiente, anillo =
 *    elipse con arcos entre pasos + anillo central con bolas. Solo escritorio (>= 768 px); en móvil
 *    queda la lista. reduced-motion: trazo final sin movimiento.
 *  - Los elementos decorativos (trazo SVG y bolas) cuelgan de .c-steps__stage, hermano de la lista.
 */
import { drawPath, observeResize, snakeGeometry, textBox } from '../../../../assets/src/shared/path-motion.js';

const observer = new IntersectionObserver(
  (entries) => {
    entries.forEach(({ target, isIntersecting }) => {
      if (!target.isConnected) {
        observer.unobserve(target);
        return;
      }
      target.classList.toggle('is-balls-on', isIntersecting);
    });
  },
  { threshold: 0.15 },
);

const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
const mobileMq = window.matchMedia('(max-width: 767px)');

/** Alto del recorrido de las bolas CSS: de la parte alta de la lista al último paso. */
function measureRun(root) {
  const stage = root.querySelector('.c-steps__stage');
  const items = root.querySelectorAll('.c-steps__item');
  const last = items[items.length - 1];
  if (stage && last) stage.style.setProperty('--steps-run', `${last.offsetTop}px`);
}

function setupPath(root) {
  const layout = root.dataset.stepsPath;
  const list = root.querySelector('.c-steps__list');
  const stage = root.querySelector('.c-steps__stage') || list;
  const nodes = list ? [...list.querySelectorAll('.c-steps__item')] : [];
  if (!list || nodes.length < 3) return;
  const balls = root.hasAttribute('data-steps-balls');
  const count = Number(root.dataset.stepsCount) || 0;
  const travel = (Number(root.dataset.stepsTravel) || 3.5) * 1000;
  const spawn = (Number(root.dataset.stepsSpawn) || 1.2) * 1000;
  const ctls = [];
  let drawn = false;
  let inView = false;
  let disposed = false;
  let io = null;
  let sizeWatch = null;

  const still = () => reduced.matches || (root.dataset.motionMobile === 'off' && mobileMq.matches);
  const clear = () => {
    ctls.splice(0).forEach((c) => c.destroy());
  };
  // Raíz fuera del DOM (Elementor re-renderizó el widget): libera todo.
  const dispose = () => {
    if (disposed) return;
    disposed = true;
    clear();
    io?.disconnect();
    sizeWatch?.disconnect();
    mobileMq.removeEventListener?.('change', rebuild);
    reduced.removeEventListener?.('change', rebuild);
  };
  const alive = () => {
    if (disposed) return false;
    if (!root.isConnected) {
      dispose();
      return false;
    }
    return true;
  };

  const build = (animate) => {
    clear();
    if (mobileMq.matches) return;
    const isStill = still();
    const trace = animate ? { delay: 250, dur: layout === 'ring' ? 1800 : 2200 } : null;
    const ballCfg = balls && count ? { count, spawn, travel, pause: layout === 'ring' ? 300 : 1200 } : null;

    if (layout === 'ring') {
      const c = nodes.map((n) => textBox(n, list));
      if (c.length < 4) return;
      const cx = (c[1].r + c[1].l + c[3].r + c[3].l) / 4;
      const cy = (c[0].t + c[0].b + c[2].t + c[2].b) / 4;
      const rx = Math.abs((c[1].l + c[1].r) / 2 - (c[3].l + c[3].r) / 2) / 2;
      const ry = Math.abs((c[2].t + c[2].b) / 2 - (c[0].t + c[0].b) / 2) / 2;
      const w = list.offsetWidth;
      const h = list.offsetHeight;
      const cuts = c.map((r) => ({ l: r.l - 18, r: r.r + 18, t: r.t - 12, b: r.b + 12 }));
      const big = `M${cx - rx} ${cy}A${rx} ${ry} 0 1 1 ${cx + rx} ${cy}A${rx} ${ry} 0 1 1 ${cx - rx} ${cy}`;
      // Hueco central: lado del pseudo-elemento ::before de la lista (clamp(160px, 18vw, 220px)).
      const core = parseFloat(getComputedStyle(list, '::before').width) || Math.min(220, Math.max(160, window.innerWidth * 0.18));
      const rr = core / 2 - 6;
      const small = `M${cx} ${cy - rr}A${rr} ${rr} 0 1 1 ${cx} ${cy + rr}A${rr} ${rr} 0 1 1 ${cx} ${cy - rr}`;
      ctls.push(drawPath(stage, { d: big, w, h, cuts, still: isStill, trace, balls: null }));
      ctls.push(
        drawPath(stage, {
          d: small,
          w,
          h,
          still: isStill,
          trace: trace ? { delay: 600, dur: 1200 } : null,
          balls: ballCfg,
        }),
      );
    } else {
      const geo = snakeGeometry(list, nodes, { mode: layout === 'zigzag' ? 'through' : 'gap' });
      if (!geo) return;
      ctls.push(drawPath(stage, { ...geo, arrow: null, still: isStill, trace: trace ? { delay: 250, dur: 2200 } : null, balls: ballCfg }));
    }
    if (inView && !isStill) ctls.forEach((c) => c.play());
  };

  io = new IntersectionObserver(
    ([entry]) => {
      if (!alive()) return;
      inView = entry.isIntersecting;
      if (inView && !drawn) {
        drawn = true;
        build(true);
      }
      ctls.forEach((c) => (inView ? c.play() : c.pause()));
    },
    { threshold: 0.25 },
  );
  io.observe(list);

  function rebuild() {
    if (!alive()) return;
    if (drawn) build(false);
  }
  // Reconstrucción agrupada: rAF + 150 ms sin cambios de tamaño.
  sizeWatch = observeResize(list, {
    measure: (el) => `${el.offsetWidth}x${el.offsetHeight}`,
    onSettle: rebuild,
    onDead: dispose,
  });
  mobileMq.addEventListener?.('change', rebuild);
  reduced.addEventListener?.('change', rebuild);
}

function init(root = document) {
  root.querySelectorAll?.('[data-steps-balls]').forEach((el) => {
    observer.observe(el);
    if (el.dataset.runReady) return;
    el.dataset.runReady = '1';
    const list = el.querySelector('.c-steps__list');
    if (!list) return;
    measureRun(el);
    observeResize(list, {
      measure: (n) => `${n.offsetWidth}x${n.offsetHeight}`,
      onFrame: () => measureRun(el),
    });
  });
  root.querySelectorAll?.('[data-steps-path]').forEach((el) => {
    if (el.dataset.pathReady) return;
    el.dataset.pathReady = '1';
    setupPath(el);
  });
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => init());
else init();

window.addEventListener('elementor/frontend/init', () => {
  window.elementorFrontend?.hooks?.addAction('frontend/element_ready/consis-steps.default', ($scope) => init($scope[0]));
});
