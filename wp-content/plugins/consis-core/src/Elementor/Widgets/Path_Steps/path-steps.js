/**
 * Camino de pasos: dibuja una línea sinuosa que une los pasos (que alternan izquierda / derecha).
 *
 * Geometría (se mide del DOM; el SVG se genera según el número de pasos):
 *  - Tramo 0: horizontal a la altura del título del paso 1, desde el final del título hasta el giro derecho.
 *  - Cada giro baja en vertical por detrás del texto del paso intermedio (la línea se interrumpe
 *    sobre el texto) y entra en el siguiente tramo horizontal, que va en sentido contrario.
 *  - Último tramo: termina junto al último paso (a su final o a la altura de su título, ver --pps-last).
 *  - Un nodo por tramo (posiciones en data-pps-nodes, % del tramo).
 *
 * Animación: cada trozo se dibuja con stroke-dashoffset (secuencial, proporcional a su longitud) y los
 * nodos aparecen al paso del trazo (WAAPI). prefers-reduced-motion o data-pps-draw="0": estado final.
 */
import { boxIn, observeResize, textBox } from '../../../../assets/src/shared/path-motion.js';

const NS = 'http://www.w3.org/2000/svg';
const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
let uid = 0;

const mk = (tag, attrs = {}) => {
  const el = document.createElementNS(NS, tag);
  Object.entries(attrs).forEach(([k, v]) => el.setAttribute(k, v));
  return el;
};
const r1 = (n) => Math.round(n * 10) / 10;

/** Trazo con longitud acumulada (líneas y cuartos de círculo). */
class Pen {
  constructor(x, y) {
    this.d = `M${r1(x)} ${r1(y)}`;
    this.x = x;
    this.y = y;
    this.len = 0;
  }

  line(x, y) {
    this.len += Math.abs(x - this.x) + Math.abs(y - this.y);
    this.d += ` L${r1(x)} ${r1(y)}`;
    this.x = x;
    this.y = y;
  }

  arc(r, x, y, sweep) {
    this.len += (Math.PI * r) / 2;
    this.d += ` A${r1(r)} ${r1(r)} 0 0 ${sweep} ${r1(x)} ${r1(y)}`;
    this.x = x;
    this.y = y;
  }
}

function setup(root) {
  const stage = root.querySelector('.c-pps__stage');
  const list = root.querySelector('.c-pps__list');
  const probe = root.querySelector('.c-pps__probe');
  const items = list ? [...list.querySelectorAll('.c-pps__item')] : [];
  if (!stage || !probe || items.length < 2) return;

  const nodePcts = (root.dataset.ppsNodes || '')
    .split(',')
    .map(Number)
    .filter((n) => Number.isFinite(n));
  const wantDraw = root.dataset.ppsDraw !== '0';
  const wantPop = root.dataset.ppsPop !== '0';
  const duration = Math.max(0.4, Number(root.dataset.ppsDur) || 2.4) * 1000;

  let svg = null;
  let anims = [];
  let played = false;
  let io = null;

  const clear = () => {
    anims.forEach((a) => a.cancel());
    anims = [];
    svg?.remove();
    svg = null;
  };

  const metrics = () => {
    const cs = getComputedStyle(probe);
    const px = (v, d) => (Number.isFinite(parseFloat(v)) ? parseFloat(v) : d);
    return {
      node: px(cs.width, 20),
      stroke: px(cs.height, 3),
      radius: px(cs.paddingRight, 16),
      end: px(cs.paddingLeft, 16),
      stub: px(cs.marginLeft, 8),
      last: (getComputedStyle(root).getPropertyValue('--pps-last') || 'bottom').trim(),
    };
  };

  function geometry(m) {
    const n = items.length;
    const box = items.map((it) => boxIn(it, stage));
    const title1 = items[0].querySelector('.c-pps__title');
    const t1 = textBox(title1, stage);
    const fs1 = parseFloat(getComputedStyle(title1).fontSize) || 20;
    const y0 = (t1.t + t1.b) / 2;
    const xs = t1.r + fs1 * 1.3;
    const R = m.radius;
    const pieces = [];
    const nodes = [];
    const bands = []; // { y, xa, xb, pen, lenAt }

    const turnX = (r) => {
      const b = box[r + 1];
      const right = items[r + 1].dataset.side === 'right';
      return b.l + (right ? 0.52 : 0.38) * (b.r - b.l);
    };

    // Alturas de los tramos.
    const ys = [y0];
    for (let j = 1; j <= n - 3; j += 1) {
      const above = box[j].b; // final del paso intermedio anterior
      const below = box[j + 1].t; // arriba del siguiente
      ys.push(below - 0.42 * Math.max(0, below - above));
    }
    if (n >= 3) {
      const lastBox = box[n - 1];
      if (m.last === 'title') {
        const tl = textBox(items[n - 1].querySelector('.c-pps__title'), stage);
        ys.push((tl.t + tl.b) / 2);
      } else {
        ys.push(lastBox.b + 6);
      }
    }

    if (n === 2) {
      const xe = box[1].l - m.end;
      const pen = new Pen(xs, y0);
      pen.line(xe, y0);
      pieces.push(pen);
      bands.push({ y: y0, xa: xs, xb: xe, pen, lenAt: 0 });
    } else {
      let pen = new Pen(xs, y0);
      let xa = xs;
      for (let r = 0; r <= n - 3; r += 1) {
        const d = r % 2 === 0 ? 1 : -1;
        const sweep = d > 0 ? 1 : 0;
        const xt = turnX(r);
        const y = ys[r];
        bands.push({ y, xa, xb: xt - d * R, pen, lenAt: pen.len, x0: pen.x });
        pen.line(xt - d * R, y);
        pen.arc(R, xt, y + R, sweep);
        const b = box[r + 1];
        const topStub = b.t - m.stub;
        if (topStub > y + R) pen.line(xt, topStub);
        pieces.push(pen);
        const yEnd = ys[r + 1] - R;
        const botStart = Math.min(b.b + m.stub, yEnd);
        pen = new Pen(xt, botStart);
        if (yEnd > botStart) pen.line(xt, yEnd);
        pen.arc(R, xt - d * R, ys[r + 1], sweep);
        xa = pen.x;
      }
      const rl = n - 2;
      const d = rl % 2 === 0 ? 1 : -1;
      const lb = box[n - 1];
      const xe = d > 0 ? lb.l - m.end : lb.r + m.end;
      bands.push({ y: ys[rl], xa, xb: xe, pen, lenAt: pen.len, x0: pen.x });
      pen.line(xe, ys[rl]);
      pieces.push(pen);
    }

    // Nodos: uno por tramo.
    if (nodePcts.length) {
      bands.forEach((b, i) => {
        const t = nodePcts[i % nodePcts.length] / 100;
        const nx = b.xa + t * (b.xb - b.xa);
        const start = b.x0 !== undefined ? b.x0 : b.xa;
        nodes.push({ x: nx, y: b.y, pen: b.pen, len: b.lenAt + Math.abs(nx - start) });
      });
    }

    const xs0 = pieces.flatMap((p) => [p.x]).concat(bands.flatMap((b) => [b.xa, b.xb]));
    const minX = Math.min(...xs0);
    const maxX = Math.max(...xs0);
    return { pieces, nodes, minX, maxX };
  }

  function build(animate) {
    clear();
    const m = metrics();
    const { pieces, nodes, minX, maxX } = geometry(m);
    const w = stage.offsetWidth;
    const h = stage.offsetHeight;
    const id = `pps-g${(uid += 1)}`;
    svg = mk('svg', { class: 'c-pps__svg', width: w, height: h, viewBox: `0 0 ${w} ${h}`, 'aria-hidden': 'true', focusable: 'false' });
    const defs = mk('defs');
    const grad = mk('linearGradient', { id, gradientUnits: 'userSpaceOnUse', x1: r1(minX), y1: 0, x2: r1(Math.max(maxX, minX + 1)), y2: 0 });
    grad.append(mk('stop', { offset: '0', style: 'stop-color:var(--pps-from)' }), mk('stop', { offset: '1', style: 'stop-color:var(--pps-to)' }));
    defs.append(grad);
    svg.append(defs);

    const paths = pieces.map((p) => {
      const el = mk('path', {
        d: p.d,
        fill: 'none',
        stroke: `url(#${id})`,
        'stroke-width': m.stroke,
        'stroke-linecap': 'round',
        'stroke-linejoin': 'round',
        pathLength: 1,
      });
      svg.append(el);
      return el;
    });
    const dots = nodes.map((nd) => {
      const el = mk('circle', { class: 'c-pps__node', cx: r1(nd.x), cy: r1(nd.y), r: m.node / 2 });
      svg.append(el);
      return el;
    });
    stage.append(svg);

    if (!animate) return;

    const total = pieces.reduce((s, p) => s + p.len, 0) || 1;
    const k = duration / total; // ms por px
    const before = [];
    pieces.reduce((acc, p) => {
      before.push(acc);
      return acc + p.len;
    }, 0);

    paths.forEach((el, i) => {
      el.style.strokeDasharray = '1 2';
      anims.push(
        el.animate([{ strokeDashoffset: 1 }, { strokeDashoffset: 0 }], {
          duration: Math.max(60, pieces[i].len * k),
          delay: before[i] * k,
          easing: 'linear',
          fill: 'both',
        }),
      );
    });
    if (wantPop) {
      dots.forEach((el, i) => {
        const pi = pieces.indexOf(nodes[i].pen);
        el.style.transformBox = 'fill-box';
        el.style.transformOrigin = 'center';
        anims.push(
          el.animate([{ transform: 'scale(0)', opacity: 0 }, { transform: 'scale(1)', opacity: 1 }], {
            duration: 380,
            delay: (before[pi] + nodes[i].len) * k,
            easing: 'cubic-bezier(.34,1.56,.64,1)',
            fill: 'both',
          }),
        );
      });
    }
    anims.forEach((a) => a.pause());
    // Al terminar se deja el estado final limpio (sin dasharray).
    anims[paths.length - 1]?.finished.then(() => {
      paths.forEach((el) => {
        el.style.strokeDasharray = '';
      });
    }).catch(() => {});
  }

  const animatable = () => wantDraw && !reduced.matches && typeof Element.prototype.animate === 'function';

  const render = () => {
    if (!root.isConnected) return;
    if (animatable() && !played) {
      build(true);
    } else {
      build(false);
    }
  };

  const play = () => {
    played = true;
    anims.forEach((a) => a.play());
  };

  render();

  if (animatable()) {
    io = new IntersectionObserver(
      (entries) => {
        if (entries.some((e) => e.isIntersecting)) {
          io.disconnect();
          play();
        }
      },
      { threshold: 0.25 },
    );
    io.observe(stage);
  }

  observeResize(stage, {
    measure: (el) => `${el.offsetWidth}x${el.offsetHeight}`,
    onSettle: render,
    onDead: () => io?.disconnect(),
  });
  document.fonts?.ready?.then(() => render());
  reduced.addEventListener?.('change', () => {
    played = true;
    render();
  });
}

function init(scope = document) {
  scope.querySelectorAll?.('.c-pps').forEach((el) => {
    if (el.dataset.ppsReady) return;
    el.dataset.ppsReady = '1';
    setup(el);
  });
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => init());
else init();

window.addEventListener('elementor/frontend/init', () => {
  window.elementorFrontend?.hooks?.addAction('frontend/element_ready/consis-path-steps.default', ($scope) => init($scope[0]));
});
