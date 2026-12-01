/**
 * Flujo con conectores animado (AE "PELOTAS" #19/#42 + trazo "Capa 30 contornos"):
 * el conector entre pasos se dibuja (trim path: stroke-dashoffset) y unas bolas
 * recorren el camino de paso en paso. Todo relativo a la entrada en pantalla.
 *
 * - El camino se calcula desde el DOM (ResizeObserver): vale en fila, columna y móvil.
 * - Las bolas solo son visibles en los tramos entre pasos (salen de un paso y
 *   entran en el siguiente); se mueven con transform/opacity (WAAPI).
 * - Tiempos de AE: bolas cada 1.267 s, 8 por pasada; tramo ~0.55 s.
 * - prefers-reduced-motion o móvil con animación desactivada: se conservan las
 *   flechas estáticas originales (estado final), sin JS de movimiento.
 * - El trazo y las bolas cuelgan de .c-flow__stage (hermano de la lista <ol>).
 * - Si Elementor re-renderiza el widget (raíz desconectada) se liberan observers y listeners.
 */
import { drawPath, observeResize, snakeGeometry } from '../../../../assets/src/shared/path-motion.js';

const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
const mobileMq = window.matchMedia('(max-width: 767px)');
const NS = 'http://www.w3.org/2000/svg';

const TRACE_DELAY = 350; // ms desde que entra en pantalla
const TRACE_DUR = 550; // ms por tramo
const TRACE_STEP = 450; // ms entre tramos
const GAP_MS = 560; // ms que tarda la bola en cruzar un tramo visible
const HID_MS = 240; // ms que tarda en cruzar un paso (oculta)
const SPAWN_MS = 1267; // salida de una bola cada 1.267 s (AE)
const BALLS = 8;
const PAUSE_MS = 1200; // pausa entre pasadas
const R = 5; // radio de la bola

const mk = (tag, attrs = {}) => {
  const el = document.createElementNS(NS, tag);
  Object.entries(attrs).forEach(([k, v]) => el.setAttribute(k, v));
  return el;
};

/**
 * Serpiente (AE "SLIDE ACSEL REINSURANCE" Capa 30 + PELOTAS): el trazo se dibuja
 * (2.4 s) y las bolas lo recorren. Solo escritorio; en móvil queda la línea CSS.
 * reduced-motion o animación móvil desactivada: trazo final, sin movimiento.
 */
function setupSnake(root) {
  const mode = root.dataset.consisFlow;
  const ol = root.querySelector('.c-flow');
  const stage = root.querySelector('.c-flow__stage') || ol;
  const nodes = ol ? [...ol.querySelectorAll('.c-flow__node')] : [];
  if (!ol || nodes.length < 3) return;
  const count = Number(root.dataset.flowCount) || 8;
  const spawn = (Number(root.dataset.flowSpawn) || 1.27) * 1000;
  const travel = (Number(root.dataset.flowTravel) || 3.5) * 1000;
  let ctl = null;
  let drawn = false;
  let inView = false;
  let disposed = false;
  let io = null;
  let sizeWatch = null;

  const still = () => reduced.matches || (root.dataset.motionMobile === 'off' && mobileMq.matches);
  const clear = () => {
    ctl?.destroy();
    ctl = null;
  };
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
    const geo = snakeGeometry(ol, nodes, { mode: 'gap' });
    if (!geo) return;
    const isStill = still();
    ctl = drawPath(stage, {
      ...geo,
      still: isStill,
      trace: mode === 'none' || !animate ? null : { delay: 350, dur: 2400 },
      balls: mode === 'balls' ? { count, spawn, travel, pause: 1200 } : null,
    });
    if (inView && !isStill) ctl.play();
  };

  io = new IntersectionObserver(
    ([entry]) => {
      if (!alive()) return;
      inView = entry.isIntersecting;
      if (inView && !drawn) {
        drawn = true;
        build(true);
      }
      if (ctl) (inView ? ctl.play() : ctl.pause());
    },
    { threshold: 0.25 },
  );
  io.observe(ol);

  function rebuild() {
    if (!alive() || !drawn) return;
    build(false);
  }
  // Reconstrucción agrupada: rAF + 150 ms sin cambios de tamaño.
  sizeWatch = observeResize(ol, {
    measure: (el) => `${el.offsetWidth}x${el.offsetHeight}`,
    onSettle: rebuild,
    onDead: dispose,
  });
  mobileMq.addEventListener?.('change', rebuild);
  reduced.addEventListener?.('change', rebuild);
}

function setup(root) {
  if (root.dataset.flowReady) return;
  root.dataset.flowReady = '1';
  if (root.dataset.flowLayout === 'snake') {
    setupSnake(root);
    return;
  }
  const mode = root.dataset.consisFlow;
  const ol = root.querySelector('.c-flow');
  if (!ol) return;
  const stage = root.querySelector('.c-flow__stage') || ol;
  const nodes = [...ol.querySelectorAll('.c-flow__node')];
  if (nodes.length < 2) return;
  const still = () => reduced.matches || (root.dataset.motionMobile === 'off' && mobileMq.matches);
  if (still()) return;

  let svg = null;
  let layer = null;
  let anims = [];
  let drawn = false; // el trazo ya terminó de dibujarse
  let inView = false;

  const segments = () => {
    const o = ol.getBoundingClientRect();
    const rects = nodes.map((n) => {
      const r = n.getBoundingClientRect();
      return { l: r.left - o.left, r: r.right - o.left, t: r.top - o.top, b: r.bottom - o.top };
    });
    const out = [];
    for (let i = 0; i < rects.length - 1; i += 1) {
      const a = rects[i];
      const c = rects[i + 1];
      const horizontal = c.l >= a.r - 1;
      const ay = (a.t + a.b) / 2;
      const ax = (a.l + a.r) / 2;
      const seg = horizontal
        ? { x1: a.r, y1: ay, x2: c.l, y2: ay, cx: (c.l + c.r) / 2, cy: ay, sx: ax, sy: ay }
        : { x1: ax, y1: a.b, x2: ax, y2: c.t, cx: ax, cy: (c.t + c.b) / 2, sx: ax, sy: ay };
      out.push(seg);
    }
    return out;
  };

  const clear = () => {
    anims.forEach((a) => a.cancel());
    anims = [];
    svg?.remove();
    layer?.remove();
  };

  const build = (animateTrace) => {
    clear();
    const segs = segments();
    const o = ol.getBoundingClientRect();
    svg = mk('svg', { class: 'c-flow__trace', width: o.width, height: o.height, viewBox: `0 0 ${o.width} ${o.height}`, 'aria-hidden': 'true', focusable: 'false' });
    segs.forEach((s, k) => {
      const dx = Math.sign(s.x2 - s.x1);
      const dy = Math.sign(s.y2 - s.y1);
      // Punta de flecha (chevron) al final del tramo.
      const h1 = [s.x2 - dx * 7 - dy * 5, s.y2 - dy * 7 + dx * 5];
      const h2 = [s.x2 - dx * 7 + dy * 5, s.y2 - dy * 7 - dx * 5];
      const path = mk('path', {
        d: `M${s.x1} ${s.y1}L${s.x2} ${s.y2}M${h1[0]} ${h1[1]}L${s.x2} ${s.y2}L${h2[0]} ${h2[1]}`,
        pathLength: '1',
        'stroke-dasharray': '1',
        'stroke-dashoffset': animateTrace ? '1' : '0',
      });
      svg.appendChild(path);
      if (animateTrace) {
        anims.push(
          path.animate([{ strokeDashoffset: 1 }, { strokeDashoffset: 0 }], {
            duration: TRACE_DUR,
            delay: TRACE_DELAY + k * TRACE_STEP,
            easing: 'ease-out',
            fill: 'both',
          }),
        );
      }
    });
    stage.appendChild(svg);
    ol.classList.add('c-flow--anim');

    if (mode !== 'balls') return;
    layer = document.createElement('div');
    layer.className = 'c-flow__balls';
    layer.setAttribute('aria-hidden', 'true');

    // Línea de tiempo de una bola: [centro paso] -> tramo visible -> [centro siguiente] ...
    const keys = [];
    let t = 0;
    const push = (x, y, s) => keys.push({ t, x, y, s });
    push(segs[0].sx, segs[0].sy, 0);
    segs.forEach((s) => {
      push(s.x1, s.y1, 0);
      const mx = (p, q, f) => p + (q - p) * f;
      t += GAP_MS * 0.3;
      push(mx(s.x1, s.x2, 0.3), mx(s.y1, s.y2, 0.3), 1);
      t += GAP_MS * 0.5;
      push(mx(s.x1, s.x2, 0.8), mx(s.y1, s.y2, 0.8), 1);
      t += GAP_MS * 0.2;
      push(s.x2, s.y2, 0);
      t += HID_MS;
      push(s.cx, s.cy, 0);
    });
    const active = keys[keys.length - 1].t;
    const period = (BALLS - 1) * SPAWN_MS + active + PAUSE_MS;
    const frames = keys.map((k) => ({
      offset: Math.min(1, k.t / period),
      transform: `translate(${k.x}px, ${k.y}px) scale(${k.s})`,
      opacity: k.s ? 1 : 0,
    }));
    // Reposo oculto hasta que se repite la pasada.
    frames.push({ offset: 1, transform: frames[frames.length - 1].transform, opacity: 0 });

    for (let i = 0; i < BALLS; i += 1) {
      const ball = document.createElement('span');
      ball.className = 'c-flow__ball';
      layer.appendChild(ball);
      const a = ball.animate(frames, {
        duration: period,
        delay: (animateTrace ? TRACE_DELAY + segs.length * TRACE_STEP + 100 : 0) + i * SPAWN_MS,
        iterations: Infinity,
        fill: 'both',
        easing: 'linear',
      });
      if (!inView) a.pause();
      anims.push(a);
    }
    stage.appendChild(layer);
  };

  let disposed = false;
  let sizeWatch = null;
  const onReduced = () => {
    if (!alive()) return;
    if (still()) {
      clear();
      ol.classList.remove('c-flow--anim');
    }
  };
  const dispose = () => {
    if (disposed) return;
    disposed = true;
    clear();
    io.disconnect();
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

  const io = new IntersectionObserver(
    ([entry]) => {
      if (!alive()) return;
      inView = entry.isIntersecting;
      if (inView && !drawn) {
        drawn = true;
        build(true);
      }
      anims.forEach((a) => (inView ? a.play() : a.pause()));
    },
    { threshold: 0.3 },
  );
  io.observe(ol);

  // Recalcula el camino si cambia el tamaño (fila <-> columna, ancho del contenedor):
  // agrupado con rAF + 150 ms sin cambios.
  sizeWatch = observeResize(ol, {
    measure: (el) => `${el.offsetWidth}x${el.offsetHeight}`,
    onSettle: () => {
      if (drawn) build(false);
    },
    onDead: dispose,
  });

  reduced.addEventListener?.('change', onReduced);
}

const init = (scope = document) => scope.querySelectorAll?.('[data-consis-flow]').forEach(setup);

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => init());
else init();

window.addEventListener('elementor/frontend/init', () => {
  window.elementorFrontend?.hooks?.addAction('frontend/element_ready/consis-flow.default', ($el) => init($el[0]));
});
