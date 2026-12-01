/**
 * Cargador perezoso de medios animados (trait Has_Media):
 *
 * - [data-consis-lottie]: reproduce un .lottie/.json con @lottiefiles/dotlottie-web.
 *   La librería y su WASM (servido desde el propio plugin, sin CDN) se cargan
 *   solo cuando el elemento se acerca al viewport.
 * - video[data-consis-video]: asigna las fuentes (data-src) al acercarse y
 *   reproduce en loop; se pausa fuera de pantalla.
 * - video[data-alpha-mp4] en Safari/WebKit (incluye iOS): reproduce un MP4 de
 *   "alfa apilado" (mitad superior = color, inferior = máscara) y lo compone
 *   en un canvas (WebGL, o Canvas 2D de respaldo).
 *
 * Solo poster (sin descargar player ni video) cuando el ajuste "Animar en
 * móvil" está desactivado y el viewport es <= 767px, o con ahorro de datos.
 * Con prefers-reduced-motion se muestra el primer fotograma / el poster.
 */
import wasmUrl from '@lottiefiles/dotlottie-web/dotlottie-player.wasm?url';
import { createCompositor, isWebKitNoChromium, watchIdle, withFirstFrame } from '../shared/alpha-video.js';

const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
// Mismo breakpoint que $bp-mobile en _mixins.scss. Se evalúa al cargar.
const mobileMq = window.matchMedia('(max-width: 767px)');
let libPromise = null;

function loadLib() {
  libPromise ??= import('@lottiefiles/dotlottie-web').then(({ DotLottie }) => {
    DotLottie.setWasmUrl(new URL(wasmUrl, import.meta.url).href);
    return DotLottie;
  });
  return libPromise;
}

/** ¿Mostrar solo el poster (sin descargar nada)? */
function shouldStayStill(wrap) {
  if (navigator.connection?.saveData === true) return true;
  return !!wrap?.dataset.stillMobile && mobileMq.matches;
}

// ---------------------------------------------------------------- Lottie
function startLottie(el) {
  const canvas = el.querySelector('canvas');
  if (!canvas || el.dataset.lottieReady) return;
  el.dataset.lottieReady = '1';

  // Decisión antes del import(): no se descarga ni el player ni el WASM.
  if (shouldStayStill(el)) {
    el.classList.add('is-still');
    canvas.style.display = 'none';
    return;
  }

  loadLib().then((DotLottie) => {
    const player = new DotLottie({
      canvas,
      src: el.dataset.consisLottie,
      loop: el.dataset.loop !== 'false',
      autoplay: !reduced,
      renderConfig: { autoResize: true, devicePixelRatio: Math.min(window.devicePixelRatio || 1, 2) },
    });
    player.addEventListener('load', () => el.classList.add('is-loaded'));
    el.consisPlayer = player;
  });
}

// ------------------------------------------------- Video con alfa apilado
function newAlphaCanvas(video) {
  const canvas = document.createElement('canvas');
  canvas.className = 'c-media__alpha';
  canvas.style.display = 'none';
  ['role', 'aria-label', 'aria-hidden'].forEach((a) => {
    if (video.hasAttribute(a)) canvas.setAttribute(a, video.getAttribute(a));
  });
  return canvas;
}

/**
 * Ajustes de bucle del video (data-loop="0" / data-loop-from="X").
 * Sin ninguno de los dos: { once: false, from: 0 } y se usa el atributo loop.
 */
function loopConfig(video) {
  const once = video.dataset.loop === '0';
  const from = once ? 0 : Math.max(0, parseFloat(video.dataset.loopFrom) || 0);
  return { once, from };
}

/**
 * Bucle "desde un segundo" sobre un <video> sin atributo loop: al llegar al
 * final salta a `from` y sigue. rVFC anticipa el salto un fotograma (1/30 s)
 * para evitar el parpadeo; `ended` queda como respaldo universal.
 * `canPlay()` indica si debe seguir reproduciendo (p. ej. no pausado por viewport).
 */
function setupLoopFrom(v, from, canPlay) {
  let seeking = false;
  let seekTimer = 0;
  let frameDur = 1 / 30;
  let prevMedia = -1;
  const jump = () => {
    const start = v.duration && from < v.duration - 0.05 ? from : 0;
    seeking = true;
    // Temporizador de seguridad: si 'seeked' no llega, el bucle no se queda bloqueado.
    clearTimeout(seekTimer);
    seekTimer = setTimeout(() => {
      seeking = false;
    }, 500);
    v.currentTime = start;
    if (v.paused && canPlay()) v.play().catch(() => {});
  };
  v.addEventListener('seeked', () => {
    seeking = false;
    clearTimeout(seekTimer);
  });
  v.addEventListener('ended', jump);
  if (typeof v.requestVideoFrameCallback === 'function') {
    const check = (now, meta) => {
      const dt = meta.mediaTime - prevMedia;
      if (prevMedia >= 0 && dt > 0 && dt < 0.2) frameDur = Math.max(dt, 1 / 120);
      prevMedia = meta.mediaTime;
      if (!seeking && v.duration && meta.mediaTime >= v.duration - 1.5 * frameDur) jump();
      v.requestVideoFrameCallback(check);
    };
    v.requestVideoFrameCallback(check);
  }
}

/**
 * Prepara la reproducción con alfa apilado. Devuelve { start, stop };
 * si falla algo, vuelve al video normal (WebM/MP4).
 */
function setupAlpha(video) {
  const wrap = video.parentElement;
  const hasPoster = video.hasAttribute('poster');

  const source = document.createElement('video');
  source.muted = true;
  source.defaultMuted = true;
  const loopCfg = loopConfig(video);
  source.loop = !loopCfg.once && !loopCfg.from;
  source.playsInline = true;
  source.setAttribute('playsinline', '');
  source.setAttribute('muted', '');
  source.setAttribute('aria-hidden', 'true');
  source.tabIndex = -1;
  // Reduced-motion: solo metadatos (+ primer fotograma), sin bajar el MP4 completo.
  source.preload = reduced ? 'metadata' : 'auto';
  source.style.cssText = 'position:absolute;width:1px;height:1px;opacity:0;pointer-events:none;';

  // Compositor (WebGL, o Canvas 2D de respaldo). Un canvas que ya tuvo contexto
  // WebGL no admite 2D: createCompositor pide otro.
  let canvas = null;
  let render = null;
  let glLost = null;
  const compose = () => {
    const comp = createCompositor(() => newAlphaCanvas(video));
    if (!comp) return false;
    ({ canvas, render } = comp);
    if (comp.gl) {
      // Contexto WebGL perdido (memoria, cambio de GPU): vuelve al video normal.
      glLost = (e) => {
        e.preventDefault();
        fallback();
      };
      canvas.addEventListener('webglcontextlost', glLost);
    }
    return true;
  };
  if (!compose()) return null;

  let running = false;
  let scheduled = false;
  let shown = false;
  let failed = false;
  let released = false;

  const fallback = () => {
    if (failed) return;
    failed = true;
    idleWatch?.disconnect();
    running = false;
    source.pause();
    source.remove();
    canvas.remove();
    video.style.display = '';
    video.style.position = '';
    video.style.inset = '';
    video.style.visibility = '';
    delete video.dataset.alphaMp4;
    delete video.consisAlpha;
    delete video.dataset.ready;
    startVideo(video);
  };

  const draw = () => {
    if (failed || released || source.readyState < 2 || !canvas.width) return;
    try {
      render(source);
    } catch (e) {
      fallback(); // p. ej. SecurityError por video de otro origen
      return;
    }
    if (!shown) {
      shown = true;
      canvas.style.display = '';
      // Oculto pero con geometría: el IntersectionObserver sigue viendo el
      // <video> y no lo pausa (display:none lo daría por fuera de pantalla).
      video.style.cssText += ';position:absolute;inset:0;visibility:hidden;';
    }
  };

  const tick = () => {
    scheduled = false;
    if (!running || failed) return;
    draw();
    // Pausado/terminado con un fotograma ya dibujado: no se reprograma;
    // 'play' y 'seeked' lo reanudan.
    if ((source.paused || source.ended) && shown) return;
    schedule();
  };

  function schedule() {
    if (scheduled || !running) return;
    scheduled = true;
    if (typeof source.requestVideoFrameCallback === 'function') source.requestVideoFrameCallback(tick);
    else requestAnimationFrame(tick);
  }

  source.addEventListener('loadedmetadata', () => {
    canvas.width = source.videoWidth;
    canvas.height = Math.floor(source.videoHeight / 2);
  });
  source.addEventListener('error', fallback);
  source.addEventListener('play', schedule);
  source.addEventListener('seeked', () => {
    draw();
    schedule();
  });
  if (loopCfg.from) setupLoopFrom(source, loopCfg.from, () => running && !reduced);
  // Sin bucle: el canvas conserva el último fotograma dibujado.
  source.addEventListener('ended', () => {
    if (loopCfg.once) draw();
  });
  source.addEventListener('loadeddata', () => {
    draw();
    if (running && !reduced) {
      source.play().catch(() => {});
      schedule();
    }
  });

  wrap.appendChild(canvas);
  wrap.appendChild(source);

  // Más de 2 s fuera de pantalla: libera el contexto WebGL (Safari limita los
  // contextos por página). Al volver se recrea y se vuelve a pintar el fotograma.
  // El <video> original sigue con visibility:hidden (no display:none) para que
  // el IntersectionObserver siga viéndolo.
  const idleWatch = canvas && render.release
    ? watchIdle(wrap, {
      onIdle: () => {
        if (failed || running || !render?.release) return;
        released = true;
        canvas.removeEventListener('webglcontextlost', glLost);
        render.release();
        canvas.remove();
      },
      onBack: () => {
        if (failed || !released) return;
        released = false;
        if (!compose()) {
          fallback();
          return;
        }
        canvas.width = source.videoWidth;
        canvas.height = Math.floor(source.videoHeight / 2);
        canvas.style.display = shown ? '' : 'none';
        wrap.insertBefore(canvas, source);
        draw();
        if (running) schedule();
      },
    })
    : null;
  source.src = reduced ? withFirstFrame(video.dataset.alphaMp4) : video.dataset.alphaMp4;
  source.load();

  return {
    start() {
      if (failed) return;
      running = true;
      if (reduced || (loopCfg.once && source.ended)) return;
      source.play().catch(() => {});
      schedule();
    },
    stop() {
      running = false;
      if (!source.paused) source.pause();
    },
  };
}

// ---------------------------------------------------------------- Video
function loadSources(video, firstFrameOnly = false) {
  if (firstFrameOnly) video.preload = 'metadata';
  video.querySelectorAll('source[data-src]').forEach((s) => {
    s.src = firstFrameOnly ? withFirstFrame(s.dataset.src) : s.dataset.src;
  });
  video.load();
}

function startVideo(video) {
  if (!video.dataset.ready) {
    // Decisión antes de asignar ningún src: solo poster.
    if (shouldStayStill(video.closest('.c-media'))) {
      video.dataset.ready = 'still';
      // Sin poster: primer fotograma (metadatos + #t=0.001) en vez de un hueco vacío.
      if (!video.hasAttribute('poster')) loadSources(video, true);
      return;
    }

    if (video.dataset.alphaMp4 && isWebKitNoChromium()) {
      // Reduced-motion con poster: no se descarga nada, se ve el poster.
      if (reduced && video.hasAttribute('poster')) {
        video.dataset.ready = 'still';
        return;
      }
      const alpha = setupAlpha(video);
      if (alpha) {
        video.dataset.ready = 'alpha';
        video.consisAlpha = alpha;
      }
    }

    if (!video.dataset.ready) {
      video.dataset.ready = '1';
      const cfg = loopConfig(video);
      if (cfg.from && !video.consisLoop) {
        video.consisLoop = true;
        setupLoopFrom(video, cfg.from, () => !reduced && video.dataset.inView === '1' && video.dataset.held !== '1');
      }
      loadSources(video);
    }
  }

  if (video.dataset.ready === 'still') return;
  video.dataset.inView = '1';
  if (video.dataset.orbitPause && !reduced && !video.consisOrbit) setupOrbitPause(video);
  // Retenido por interacción (hover/foco/toque en el orbital): sigue pausado.
  if (video.dataset.held === '1') return;
  if (video.consisAlpha) video.consisAlpha.start();
  else if (!reduced && !(video.dataset.loop === '0' && video.ended)) video.play().catch(() => {});
}

/**
 * Orbital en video: pausa mientras hay interacción con un nodo (data-orbit-pause).
 * - Ratón: pointerenter/leave de las áreas de clic; reanuda ~1 s después de salir.
 * - Foco: solo :focus-visible (un clic de ratón no deja el video retenido).
 * - Táctil: tocar un nodo retiene hasta tocar fuera.
 * Marca video.dataset.held; startVideo/stopVideo (viewport) lo respetan: fuera de
 * pantalla sigue pausado y al volver no se reproduce mientras esté retenido.
 */
function setupOrbitPause(video) {
  const wrap = video.closest('.c-media');
  const hits = wrap ? [...wrap.querySelectorAll('.c-orbit-video__hit')] : [];
  video.consisOrbit = true;
  if (!wrap || !hits.length) return;
  let hovered = 0;
  let focused = 0;
  let touched = false;
  let timer = 0;
  const ac = new AbortController();
  const { signal } = ac;
  // Libera listeners globales y timer cuando el video ya no esta en el DOM (re-render del editor).
  const teardown = () => {
    clearTimeout(timer);
    ac.abort();
  };
  const alive = () => {
    if (signal.aborted) return false;
    if (video.isConnected && wrap.isConnected) return true;
    teardown();
    return false;
  };
  const freeze = () => {
    video.dataset.held = '1';
    if (video.consisAlpha) video.consisAlpha.stop();
    else if (!video.paused) video.pause();
  };
  const thaw = () => {
    if (!alive()) return;
    delete video.dataset.held;
    if (video.dataset.inView !== '1') return;
    if (video.consisAlpha) video.consisAlpha.start();
    else if (!(video.dataset.loop === '0' && video.ended)) video.play().catch(() => {});
  };
  const update = (delay = 1000) => {
    clearTimeout(timer);
    if (!alive()) return;
    if (hovered || focused || touched) freeze();
    else if (video.dataset.held === '1') timer = setTimeout(thaw, delay);
  };
  const leave = (e) => {
    if (e.pointerType === 'touch') return;
    hovered = Math.max(0, hovered - 1);
    update();
  };
  hits.forEach((hit) => {
    hit.addEventListener('pointerenter', (e) => {
      if (e.pointerType === 'touch') return;
      hovered += 1;
      update();
    }, { signal });
    hit.addEventListener('pointerleave', leave, { signal });
    hit.addEventListener('pointercancel', leave, { signal });
    hit.addEventListener('pointerdown', (e) => {
      if (e.pointerType !== 'touch') return;
      touched = true;
      update();
    }, { signal });
    hit.addEventListener('focusin', (e) => {
      if (!e.target.matches?.(':focus-visible')) return;
      focused += 1;
      update();
    }, { signal });
    hit.addEventListener('focusout', () => {
      focused = Math.max(0, focused - 1);
      update();
    }, { signal });
  });
  document.addEventListener('pointerdown', (e) => {
    if (!alive()) return;
    if (!touched || e.pointerType !== 'touch' || e.target.closest?.('.c-orbit-video__hit')) return;
    touched = false;
    update(0);
  }, { passive: true, signal });
  // bfcache: al volver de la cache no debe quedar el estado tactil/retenido.
  window.addEventListener('pageshow', (e) => {
    if (!e.persisted || !alive()) return;
    hovered = 0;
    focused = 0;
    touched = false;
    update(0);
  }, { signal });
}

function stopVideo(video) {
  video.dataset.inView = '0';
  if (video.consisAlpha) video.consisAlpha.stop();
  else if (!video.paused) video.pause();
}

const observer = new IntersectionObserver(
  (entries) => {
    entries.forEach(({ target, isIntersecting }) => {
      if (target.matches('video')) {
        if (isIntersecting) startVideo(target);
        else stopVideo(target);
        return;
      }
      if (isIntersecting) {
        startLottie(target);
        observer.unobserve(target);
      }
    });
  },
  { rootMargin: '200px 0px' },
);

export function init(root = document) {
  root.querySelectorAll?.('[data-consis-lottie], video[data-consis-video]').forEach((el) => observer.observe(el));
}

let hooked = false;
function hookEditor() {
  const ef = window.elementorFrontend;
  if (hooked || !ef?.hooks || !ef.isEditMode?.()) return;
  hooked = true;
  ef.hooks.addAction('frontend/element_ready/global', ($scope) => init($scope[0]));
}

if (window.elementorFrontend?.hooks) hookEditor();
window.addEventListener('elementor/frontend/init', hookEditor);
window.jQuery?.(window).on('elementor/frontend/init', hookEditor);

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => init());
else init();
