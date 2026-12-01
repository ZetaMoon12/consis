/**
 * Monedas en video (AE "MONEDA *"): giran de una en una, en el orden y la
 * cadencia de After Effects, en bucle mientras la sección está en pantalla.
 *
 * - Chromium/Firefox: WebM con alfa. Safari/iOS (WebKit): MP4 de alfa apilado
 *   compuesto en canvas (primitivas compartidas con lottie-loader.js). Si el
 *   contexto WebGL se pierde, la moneda vuelve al <video> WebM normal; con la
 *   moneda más de 2 s fuera de pantalla se libera el contexto y se recrea al volver.
 * - Entre turnos la moneda queda en su último fotograma (≈ póster: 380° = 20°).
 * - prefers-reduced-motion, ahorro de datos o móvil con "animar" desactivado:
 *   solo póster, sin descargar video.
 * - Botón de pausa/reanudación (WCAG 2.2.2).
 */
import { createCompositor, isWebKitNoChromium, watchIdle } from '../../../../assets/src/shared/alpha-video.js';
import { addPauseToggle } from '../../../../assets/src/shared/pause-toggle.js';

const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
const mobileMq = window.matchMedia('(max-width: 767px)');
const LEAD = 600; // ms tras entrar en pantalla (el bloque hace fade de ~0.6 s)
const TAIL = 600; // ms de pausa antes de repetir el ciclo

function stayStill(root) {
  if (reduced.matches || navigator.connection?.saveData === true) return true;
  return root.dataset.coinMobile === 'off' && mobileMq.matches;
}

function newCanvas() {
  const c = document.createElement('canvas');
  c.className = 'c-coin__canvas';
  c.setAttribute('aria-hidden', 'true');
  c.style.display = 'none';
  return c;
}

/** Reproductor de una moneda: { prepare, play, stop }. */
function makePlayer(coin) {
  const video = coin.querySelector('video');
  const alphaUrl = video.dataset.alphaMp4;
  const useAlpha = !!alphaUrl && isWebKitNoChromium();
  let prepared = false;

  const loadWebm = () => {
    video.querySelectorAll('source[data-src]').forEach((s) => {
      s.src = s.dataset.src;
    });
    video.preload = 'auto';
    video.load();
  };

  const plain = {
    prepare() {
      if (prepared) return;
      prepared = true;
      loadWebm();
    },
    play() {
      this.prepare();
      try {
        video.currentTime = 0;
      } catch (e) {
        /* sin metadatos aún: empieza en 0 */
      }
      video.play().catch(() => {});
    },
    stop() {
      if (!video.paused) video.pause();
    },
  };
  if (!useAlpha) return plain;

  // Alfa apilado compuesto en canvas. El compositor se crea al preparar la
  // moneda (no antes) para no gastar contextos WebGL en monedas que no giran.
  let impl = null; // alpha, o plain si hay que volver al WebM
  let canvas = null;
  let render = null;
  let glLost = null;
  let running = false;
  let active = false; // en su turno
  let shown = false;
  let released = false;
  let degraded = false;
  let idleWatch = null;

  const source = document.createElement('video');
  source.muted = true;
  source.defaultMuted = true;
  source.playsInline = true;
  source.setAttribute('playsinline', '');
  source.setAttribute('muted', '');
  source.setAttribute('aria-hidden', 'true');
  source.tabIndex = -1;
  source.preload = 'auto';
  source.style.cssText = 'position:absolute;width:1px;height:1px;opacity:0;pointer-events:none;';

  // Vuelve al <video> WebM normal (contexto perdido o sin compositor posible).
  const degrade = () => {
    if (degraded) return;
    degraded = true;
    idleWatch?.disconnect();
    running = false;
    source.pause();
    source.remove();
    canvas?.remove();
    video.classList.remove('is-composited');
    impl = plain;
    prepared = false;
    if (active) plain.play();
  };

  const compose = () => {
    const comp = createCompositor(newCanvas);
    if (!comp) return false;
    ({ canvas, render } = comp);
    if (comp.gl) {
      glLost = (e) => {
        e.preventDefault();
        degrade();
      };
      canvas.addEventListener('webglcontextlost', glLost);
    }
    if (source.videoWidth) {
      canvas.width = source.videoWidth;
      canvas.height = Math.floor(source.videoHeight / 2);
    }
    return true;
  };

  const draw = () => {
    if (degraded || released || !canvas || source.readyState < 2 || !canvas.width) return;
    try {
      render(source);
    } catch (e) {
      return;
    }
    if (!shown) {
      shown = true;
      canvas.style.display = '';
      video.classList.add('is-composited');
    }
  };
  const tick = () => {
    if (!running || degraded) return;
    draw();
    if (source.paused || source.ended) return;
    if (source.requestVideoFrameCallback) source.requestVideoFrameCallback(tick);
    else requestAnimationFrame(tick);
  };
  source.addEventListener('loadedmetadata', () => {
    if (!canvas) return;
    canvas.width = source.videoWidth;
    canvas.height = Math.floor(source.videoHeight / 2);
  });
  source.addEventListener('loadeddata', draw);
  source.addEventListener('seeked', draw);
  source.addEventListener('ended', draw);
  source.addEventListener('play', () => {
    running = true;
    tick();
  });

  const alpha = {
    prepare() {
      if (prepared) return;
      prepared = true;
      if (!compose()) {
        degrade();
        return;
      }
      coin.appendChild(canvas);
      coin.appendChild(source);
      source.src = alphaUrl;
      source.load();
      // Más de 2 s fuera de pantalla: libera el contexto WebGL; se recrea al volver.
      if (render.release) {
        idleWatch = watchIdle(coin, {
          onIdle: () => {
            if (degraded || running || released || !canvas) return;
            released = true;
            canvas.removeEventListener('webglcontextlost', glLost);
            render.release();
            canvas.remove();
            video.classList.remove('is-composited');
          },
          onBack: () => {
            if (degraded || !released) return;
            released = false;
            if (!compose()) {
              degrade();
              return;
            }
            canvas.style.display = 'none';
            coin.insertBefore(canvas, source);
            shown = false; // vuelve a ocultar el <video> al pintar
            draw();
          },
        });
      }
    },
    play() {
      this.prepare();
      if (degraded) return;
      running = true;
      try {
        source.currentTime = 0;
      } catch (e) {
        /* sin metadatos aún */
      }
      source.play().catch(() => {});
    },
    stop() {
      running = false;
      if (!source.paused) source.pause();
    },
  };
  impl = alpha;

  return {
    prepare: () => impl.prepare(),
    play() {
      active = true;
      impl.play();
    },
    stop() {
      active = false;
      impl.stop();
    },
  };
}

function setup(root) {
  if (root.dataset.coinsReady) return;
  root.dataset.coinsReady = '1';
  if (stayStill(root)) return;

  const dur = (parseFloat(root.dataset.consisCoins) || 3.25) * 1000;
  const coins = [...root.querySelectorAll('.c-coin')]
    .map((el, i) => ({ el, i, start: parseFloat(el.dataset.start) || 0 }))
    .sort((a, b) => a.start - b.start || a.i - b.i);
  if (!coins.length) return;
  const base = coins[0].start;
  const turns = coins.map((c) => ({ off: (c.start - base) * 1000, player: makePlayer(c.el), el: c.el }));
  const period = turns[turns.length - 1].off + dur + TAIL;

  let timers = [];
  let visible = false;
  let userPaused = false;
  let toggle = null;
  let io = null;
  let disposed = false;

  const later = (fn, ms) => timers.push(setTimeout(fn, ms));
  const cycle = (lead) => {
    turns.forEach((t, k) => {
      later(() => t.player.prepare(), Math.max(0, lead + t.off - 2500)); // precarga del siguiente turno
      later(() => {
        root.dataset.coinActive = String(k);
        t.el.classList.add('is-playing');
        t.player.play();
      }, lead + t.off);
      later(() => t.el.classList.remove('is-playing'), lead + t.off + dur);
    });
    later(() => cycle(0), lead + period);
  };
  const start = () => {
    timers.forEach(clearTimeout);
    timers = [];
    cycle(LEAD);
  };
  const stop = () => {
    timers.forEach(clearTimeout);
    timers = [];
    turns.forEach((t) => {
      t.player.stop();
      t.el.classList.remove('is-playing');
    });
    delete root.dataset.coinActive;
  };
  const dispose = () => {
    if (disposed) return;
    disposed = true;
    stop();
    io?.disconnect();
    toggle?.destroy();
    reduced.removeEventListener?.('change', sync);
  };
  function sync() {
    if (disposed) return;
    if (!root.isConnected) {
      dispose();
      return;
    }
    if (toggle) toggle.button.hidden = reduced.matches;
    if (visible && !userPaused && !reduced.matches) start();
    else stop();
  }

  io = new IntersectionObserver(
    ([entry]) => {
      visible = entry.isIntersecting;
      sync();
    },
    { threshold: 0.2 },
  );
  io.observe(root);

  // Botón de pausa tras la rejilla de monedas.
  toggle = addPauseToggle({
    target: root.querySelector('.c-circles') || root.lastElementChild,
    onChange: (paused) => {
      userPaused = paused;
      sync();
    },
  });
  toggle.button.classList.add('c-pause--block');
  reduced.addEventListener?.('change', sync);
}

const init = (scope = document) => scope.querySelectorAll?.('[data-consis-coins]').forEach(setup);

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => init());
else init();

window.addEventListener('elementor/frontend/init', () => {
  window.elementorFrontend?.hooks?.addAction('frontend/element_ready/consis-icon-circles.default', ($el) => init($el[0]));
});
