/**
 * Caminos animados compartidos (Flow "serpiente" y Steps 2x2 / anillo / zigzag).
 *
 * AE: un trazo rojo/azul/naranja con curvas que se dibuja (trim path) y bolas que
 * lo recorren (escala 0 a 100 en ~0.4 s, salen en ~0.27 s, una cada ~1.1-1.4 s).
 *
 *  - Geometria: se mide del DOM con offsetLeft/offsetTop (ignora transform, asi no
 *    depende de que el reveal haya terminado) y con Range para el texto real.
 *  - Todo se mueve con transform/opacity (WAAPI) y stroke-dashoffset.
 *  - `still: true` (reduced-motion): se dibuja el estado final, sin bolas ni trazo.
 */
const NS = 'http://www.w3.org/2000/svg';
let uid = 0;

const mk = (tag, attrs = {}) => {
  const el = document.createElementNS(NS, tag);
  Object.entries(attrs).forEach(([k, v]) => el.setAttribute(k, v));
  return el;
};

const num = (n) => Math.round(n * 10) / 10;

/** Caja de un elemento relativa a `host` (offset, sin transform). */
export function boxIn(el, host) {
  let l = 0;
  let t = 0;
  let n = el;
  let guard = 0;
  while (n && n !== host && guard < 12) {
    l += n.offsetLeft;
    t += n.offsetTop;
    n = n.offsetParent;
    guard += 1;
  }
  return { l, t, r: l + el.offsetWidth, b: t + el.offsetHeight };
}

/** Caja ajustada al texto de un nodo, relativa a `host`. */
export function textBox(node, host) {
  const box = boxIn(node, host);
  const nr = node.getBoundingClientRect();
  const walker = document.createTreeWalker(node, NodeFilter.SHOW_TEXT, {
    acceptNode: (n) => (n.nodeValue.trim() ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_REJECT),
  });
  const range = document.createRange();
  let l = Infinity;
  let r = -Infinity;
  let t = Infinity;
  let b = -Infinity;
  while (walker.nextNode()) {
    range.selectNodeContents(walker.currentNode);
    const rr = range.getBoundingClientRect();
    if (!rr.width) continue;
    l = Math.min(l, rr.left);
    r = Math.max(r, rr.right);
    t = Math.min(t, rr.top);
    b = Math.max(b, rr.bottom);
  }
  if (!Number.isFinite(l)) return box;
  return { l: box.l + (l - nr.left), r: box.l + (r - nr.left), t: box.t + (t - nr.top), b: box.t + (b - nr.top) };
}

/** Polilinea con esquinas redondeadas (curvas Q). */
export function roundedPath(pts, radius = 28) {
  let d = `M${num(pts[0][0])} ${num(pts[0][1])}`;
  for (let i = 1; i < pts.length - 1; i += 1) {
    const [px, py] = pts[i - 1];
    const [cx, cy] = pts[i];
    const [nx, ny] = pts[i + 1];
    const d1 = Math.hypot(px - cx, py - cy) || 1;
    const d2 = Math.hypot(nx - cx, ny - cy) || 1;
    const r = Math.min(radius, d1 / 2, d2 / 2);
    d += `L${num(cx + ((px - cx) / d1) * r)} ${num(cy + ((py - cy) / d1) * r)}`;
    d += `Q${num(cx)} ${num(cy)} ${num(cx + ((nx - cx) / d2) * r)} ${num(cy + ((ny - cy) / d2) * r)}`;
  }
  const last = pts[pts.length - 1];
  return `${d}L${num(last[0])} ${num(last[1])}`;
}

/**
 * Serpiente: lineas horizontales unidas por curvas.
 *  mode 'gap'     -> lineas entre los textos (Flow, Servicios 2x2).
 *  mode 'through' -> cada linea pasa por el nodo (Consultoria): se enmascara tras el texto.
 * Los nodos pares caen a la izquierda; la linea k va a la derecha si k es par.
 * Devuelve { d, cuts, arrow, w, h } o null si hay menos de 3 nodos.
 */
export function snakeGeometry(host, nodes, { mode = 'gap', radius = 30, margin = 4, gap = 14 } = {}) {
  const n = nodes.length;
  if (n < 3) return null;
  const w = host.offsetWidth;
  const h = host.offsetHeight;
  const c = nodes.map((node) => textBox(node, host));
  const mid = (r) => (r.t + r.b) / 2;
  const xL = margin;
  const xR = w - margin;
  const lines = n - 1 + (mode === 'through' ? 1 : 0);
  const y = [];
  for (let k = 0; k < lines; k += 1) {
    if (mode === 'through') y.push(mid(c[k]));
    else if (k === 0) y.push(mid(c[0]));
    else if (k === lines - 1) y.push(mid(c[n - 1]));
    else y.push((c[k].b + c[k + 1].t) / 2);
  }
  const pts = [[c[0].r + gap, y[0]]];
  for (let k = 0; k < lines - 1; k += 1) {
    const x = k % 2 === 0 ? xR : xL;
    pts.push([x, y[k]], [x, y[k + 1]]);
  }
  const lastK = lines - 1;
  const rightward = lastK % 2 === 0;
  const endX = rightward ? c[n - 1].l - gap : c[n - 1].r + gap;
  pts.push([endX, y[lastK]]);
  const cuts =
    mode === 'through'
      ? c.slice(1, n - 1).map((r) => ({ l: r.l - 16, r: r.r + 16, t: r.t - 6, b: r.b + 6 }))
      : [];
  return { d: roundedPath(pts, radius), cuts, arrow: { x: endX, y: y[lastK], dx: rightward ? 1 : -1, dy: 0 }, w, h };
}

/**
 * Dibuja `d` sobre `host` (posicionado) y devuelve un controlador.
 * o: { d, w, h, cuts, arrow, still, trace:{delay,dur}|null, balls:{count,spawn,travel,pause,popIn,popOut}|null }
 */
export function drawPath(host, o) {
  const id = `cp${(uid += 1)}`;
  const w = o.w ?? host.offsetWidth;
  const h = o.h ?? host.offsetHeight;
  const anims = [];
  const nodes = [];

  const svg = mk('svg', { class: 'c-path', width: w, height: h, viewBox: `0 0 ${w} ${h}`, 'aria-hidden': 'true', focusable: 'false' });
  const defs = mk('defs');
  const grad = mk('linearGradient', { id: `${id}g`, gradientUnits: 'userSpaceOnUse', x1: 0, y1: 0, x2: 0, y2: h });
  grad.appendChild(mk('stop', { offset: 0, style: 'stop-color:var(--path-from,#203669)' }));
  grad.appendChild(mk('stop', { offset: 1, style: 'stop-color:var(--path-to,#335dcb)' }));
  defs.appendChild(grad);
  const cuts = o.cuts || [];
  if (cuts.length) {
    const mask = mk('mask', { id: `${id}m`, maskUnits: 'userSpaceOnUse', x: -40, y: -40, width: w + 80, height: h + 80 });
    mask.appendChild(mk('rect', { x: -40, y: -40, width: w + 80, height: h + 80, fill: '#fff' }));
    cuts.forEach((c) => mask.appendChild(mk('rect', { x: c.l, y: c.t, width: c.r - c.l, height: c.b - c.t, fill: '#000' })));
    defs.appendChild(mask);
  }
  svg.appendChild(defs);

  const attrs = { class: 'c-path__line', d: o.d, stroke: `url(#${id}g)` };
  if (cuts.length) attrs.mask = `url(#${id}m)`;
  const line = mk('path', attrs);
  const animTrace = !o.still && o.trace;
  if (animTrace) {
    line.setAttribute('pathLength', '1');
    line.setAttribute('stroke-dasharray', '1');
    line.setAttribute('stroke-dashoffset', '1');
  }
  svg.appendChild(line);

  let arrow = null;
  if (o.arrow) {
    const { x, y, dx, dy } = o.arrow;
    const nx = -dy;
    const ny = dx;
    arrow = mk('path', {
      class: 'c-path__arrow',
      d: `M${num(x - dx * 11 + nx * 8)} ${num(y - dy * 11 + ny * 8)}L${num(x)} ${num(y)}L${num(x - dx * 11 - nx * 8)} ${num(y - dy * 11 - ny * 8)}`,
    });
    if (animTrace) arrow.setAttribute('opacity', '0');
    svg.appendChild(arrow);
  }
  host.appendChild(svg);
  nodes.push(svg);

  if (animTrace) {
    anims.push(
      line.animate([{ strokeDashoffset: 1 }, { strokeDashoffset: 0 }], {
        duration: o.trace.dur,
        delay: o.trace.delay,
        easing: 'ease-in-out',
        fill: 'both',
      }),
    );
    if (arrow) {
      anims.push(
        arrow.animate([{ opacity: 0 }, { opacity: 1 }], {
          duration: 220,
          delay: o.trace.delay + o.trace.dur - 160,
          fill: 'both',
        }),
      );
    }
  }

  if (!o.still && o.balls && o.balls.count > 0) {
    const { count, spawn, travel, pause = 1200, popIn = 400, popOut = 270 } = o.balls;
    const len = line.getTotalLength();
    const steps = Math.max(48, Math.min(260, Math.round(len / 9)));
    const period = (count - 1) * spawn + travel + pause;
    const inCut = (p) => cuts.some((c) => p.x > c.l && p.x < c.r && p.y > c.t && p.y < c.b);
    const frames = [];
    for (let i = 0; i <= steps; i += 1) {
      const f = i / steps;
      const t = f * travel;
      const p = line.getPointAtLength(f * len);
      let s = Math.min(1, t / popIn) * Math.min(1, (travel - t) / popOut);
      if (inCut(p)) s = 0;
      s = Math.max(0, s);
      frames.push({ offset: Math.min(1, t / period), transform: `translate(${num(p.x)}px, ${num(p.y)}px) scale(${num(s * 100) / 100})`, opacity: s > 0 ? 1 : 0 });
    }
    const lastFrame = frames[frames.length - 1];
    frames.push({ offset: 1, transform: lastFrame.transform, opacity: 0 });
    const layer = document.createElement('div');
    layer.className = 'c-path__balls';
    layer.setAttribute('aria-hidden', 'true');
    const startAt = animTrace ? o.trace.delay + o.trace.dur : 0;
    for (let i = 0; i < count; i += 1) {
      const ball = document.createElement('span');
      ball.className = 'c-path__ball';
      layer.appendChild(ball);
      anims.push(
        ball.animate(frames, { duration: period, delay: startAt + i * spawn, iterations: Infinity, fill: 'both', easing: 'linear' }),
      );
    }
    host.appendChild(layer);
    nodes.push(layer);
  }

  anims.forEach((a) => a.pause());
  return {
    play: () => anims.forEach((a) => a.play()),
    pause: () => anims.forEach((a) => a.pause()),
    destroy: () => {
      anims.forEach((a) => a.cancel());
      nodes.forEach((n) => n.remove());
    },
  };
}

/**
 * Observa el tamaño de `el` agrupando los cambios: el ResizeObserver se pasa por
 * requestAnimationFrame (un solo cálculo por fotograma) y `onSettle` se llama
 * tras `delay` ms sin cambios (reconstrucción pesada, como Logos). `onFrame`
 * (opcional) se llama en cada fotograma con cambio. Si `alive()` deja de ser
 * cierto (Elementor re-renderizó el widget), se libera todo y se llama a `onDead`.
 * La primera observación (tamaño inicial) se ignora.
 *
 * @returns {{ disconnect: () => void }}
 */
export function observeResize(el, { measure, onFrame, onSettle, onDead, alive = () => el.isConnected, delay = 150 }) {
  let last = measure(el);
  let raf = 0;
  let timer = 0;
  let dead = false;
  const ro = new ResizeObserver(() => {
    cancelAnimationFrame(raf);
    raf = requestAnimationFrame(() => {
      if (dead) return;
      if (!alive()) {
        disconnect();
        onDead?.();
        return;
      }
      const key = measure(el);
      if (key === last) return;
      last = key;
      onFrame?.();
      clearTimeout(timer);
      timer = setTimeout(() => {
        if (dead) return;
        if (!alive()) {
          disconnect();
          onDead?.();
          return;
        }
        onSettle?.();
      }, delay);
    });
  });
  function disconnect() {
    dead = true;
    ro.disconnect();
    cancelAnimationFrame(raf);
    clearTimeout(timer);
  }
  ro.observe(el);
  return { disconnect };
}
