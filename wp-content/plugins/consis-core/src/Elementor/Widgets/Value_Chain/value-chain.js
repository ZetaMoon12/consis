/**
 * Cadena de valor circular (AE comp "ciclo" #87): cinco puntos recorren el
 * anillo en bucle, periodo 4.333 s, entrando uno tras otro (desfases de AE:
 * 0 / 0.875 / 1.792 / 2.75 / 3.458 s). Empieza al entrar en pantalla y se
 * pausa fuera. Sin movimiento con prefers-reduced-motion ni en móvil (donde el
 * anillo no se muestra). La trayectoria se mide del anillo (elipse) y se
 * recalcula al cambiar el tamaño (agrupado con rAF + 150 ms); solo se anima
 * transform/opacity. Si Elementor re-renderiza el widget se libera todo.
 */
import { observeResize } from '../../../../assets/src/shared/path-motion.js';

const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
const PERIOD = 4333;
const DELAYS = [0, 875, 1792, 2750, 3458];
const SAMPLES = 48;
const RING_BORDER = 14; // px, igual que .c-chain__ring

function setup(root) {
  if (root.dataset.chainReady) return;
  root.dataset.chainReady = '1';
  const diagram = root.querySelector('.c-chain__diagram');
  const ring = root.querySelector('.c-chain__ring');
  if (!diagram || !ring || reduced.matches) return;

  let layer = null;
  let anims = [];
  let inView = false;
  let started = false;
  let disposed = false;
  let io = null;
  let sizeWatch = null;

  const clear = () => {
    anims.forEach((a) => a.cancel());
    anims = [];
    layer?.remove();
    layer = null;
  };

  const build = () => {
    clear();
    if (getComputedStyle(ring).display === 'none') return; // móvil: sin anillo
    const d = diagram.getBoundingClientRect();
    const r = ring.getBoundingClientRect();
    const cx = r.left - d.left + r.width / 2;
    const cy = r.top - d.top + r.height / 2;
    const rx = r.width / 2 - RING_BORDER / 2;
    const ry = r.height / 2 - RING_BORDER / 2;
    const frames = [];
    for (let j = 0; j <= SAMPLES; j += 1) {
      const a = (2 * Math.PI * j) / SAMPLES; // sentido horario desde arriba
      frames.push({
        offset: j / SAMPLES,
        transform: `translate(${(cx + rx * Math.sin(a)).toFixed(2)}px, ${(cy - ry * Math.cos(a)).toFixed(2)}px)`,
      });
    }
    layer = document.createElement('div');
    layer.className = 'c-chain__dots';
    layer.setAttribute('aria-hidden', 'true');
    DELAYS.forEach((delay) => {
      const dot = document.createElement('span');
      dot.className = 'c-chain__dot';
      layer.appendChild(dot);
      anims.push(
        dot.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 300, delay, fill: 'both' }),
        dot.animate(frames, { duration: PERIOD, delay, iterations: Infinity, easing: 'linear', fill: 'backwards' }),
      );
    });
    ring.after(layer); // tras el anillo y antes de los nodos: los nodos quedan por encima
    if (!inView) anims.forEach((a) => a.pause());
  };

  const onReduced = () => {
    if (alive() && reduced.matches) clear();
  };
  const dispose = () => {
    if (disposed) return;
    disposed = true;
    clear();
    io?.disconnect();
    sizeWatch?.disconnect();
    reduced.removeEventListener?.('change', onReduced);
  };
  const alive = () => {
    if (disposed) return false;
    if (!root.isConnected) {
      dispose();
      return false;
    }
    return true;
  };

  io = new IntersectionObserver(
    ([entry]) => {
      if (!alive()) return;
      inView = entry.isIntersecting;
      if (inView && !started) {
        started = true;
        build();
      }
      anims.forEach((a) => (inView ? a.play() : a.pause()));
    },
    { threshold: 0.3 },
  );
  io.observe(diagram);

  sizeWatch = observeResize(diagram, {
    measure: (el) => el.offsetWidth,
    onSettle: () => {
      if (started) build();
    },
    onDead: dispose,
  });

  reduced.addEventListener?.('change', onReduced);
}

const init = (scope = document) => scope.querySelectorAll?.('[data-consis-chain]').forEach(setup);

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => init());
else init();

window.addEventListener('elementor/frontend/init', () => {
  window.elementorFrontend?.hooks?.addAction('frontend/element_ready/consis-value-chain.default', ($el) => init($el[0]));
});
