/**
 * Globo de presencia.
 *
 * - Modo imagen (mapa plano): los puntos aparecen en secuencia y las etiquetas
 *   se muestran de una en una, en bucle.
 * - Modo video (data-globe-track="lon0,lat0,segundos"): la esfera del video gira
 *   y cada pin (data-lon / data-lat) se proyecta sobre ella en cada fotograma a
 *   partir del tiempo del video; solo se ve mientras mira al frente. Las
 *   etiquetas salen de país en país (entrada 530 ms, pausa 900 ms, salida 600 ms
 *   en CSS). Solo se escribe translate/scale/opacity (compositor).
 * - Con reduced-motion, móvil sin animación o sin reproducir: pose del primer
 *   fotograma (póster), sin movimiento.
 */
const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const mobileMq = window.matchMedia('(max-width: 767px)');
const RAD = Math.PI / 180;
const seqMq = window.matchMedia('(min-width: 768px) and (prefers-reduced-motion: no-preference)');
const HOLD = 1430; // ms con la etiqueta abierta (0.53 s de entrada + 0.9 s fija)

// Estado por globo: ¿en pantalla?, temporizadores y observadores a liberar.
// Si Elementor re-renderiza el widget (raíz desconectada) todo se libera.
function makeState(root) {
  const st = {
    inView: false,
    covered: false, // tapado por la tarjeta (.is-pin-stage.is-covered)
    videos: () => [],
    disposed: false,
    intervals: new Set(),
    timeouts: new Set(),
    cleanups: [],
    onView: null,
    // En pantalla y visible (no cubierto): lo que decide si hay que animar.
    active: () => st.inView && !st.covered,
    interval(fn, ms) {
      const id = setInterval(fn, ms);
      st.intervals.add(id);
      return id;
    },
    timeout(fn, ms) {
      const id = setTimeout(() => {
        st.timeouts.delete(id);
        fn();
      }, ms);
      st.timeouts.add(id);
      return id;
    },
    // true mientras el globo existe; si ya no está en el DOM, lo libera todo.
    alive() {
      if (st.disposed) return false;
      if (!root.isConnected) {
        st.dispose();
        return false;
      }
      return true;
    },
    dispose() {
      if (st.disposed) return;
      st.disposed = true;
      st.intervals.forEach(clearInterval);
      st.timeouts.forEach(clearTimeout);
      st.intervals.clear();
      st.timeouts.clear();
      st.cleanups.splice(0).forEach((fn) => fn());
    },
  };
  return st;
}

// ------------------------------------------------------------- Modo imagen
function revealFlat(root, pins, st) {
  const interval = Number(root.dataset.consisGlobe) || 900;

  if (reduced) {
    pins.forEach((p) => p.classList.add('is-visible', 'is-active'));
    return;
  }

  pins.forEach((p, i) => st.timeout(() => p.classList.add('is-visible'), 120 * i));

  let current = -1;
  const next = () => {
    // Las etiquetas no ciclan fuera de pantalla ni con la pestaña oculta.
    if (!st.alive() || !st.active() || document.hidden) return;
    pins[current]?.classList.remove('is-active');
    current = (current + 1) % pins.length;
    pins[current].classList.add('is-active');
  };
  st.timeout(() => {
    next();
    st.interval(next, interval);
  }, 120 * pins.length + 200);
}

// -------------------------------------------------------------- Modo video
function revealSphere(root, pins, st) {
  const [lon0, lat0, period] = root.dataset.globeTrack.split(',').map(Number);
  const interval = Number(root.dataset.consisGlobe) || 900;
  const sphere = root.querySelector('.c-globe__sphere');
  if (!sphere || !Number.isFinite(lon0)) return revealFlat(root, pins, st);

  const still = reduced || (mobileMq.matches && !!sphere.querySelector('[data-still-mobile]'));
  const sinLat0 = Math.sin(lat0 * RAD);
  const cosLat0 = Math.cos(lat0 * RAD);
  const data = pins.map((el) => ({ el, lon: Number(el.dataset.lon), lat: Number(el.dataset.lat), f: 0 }));

  let size = sphere.clientWidth;
  const ro = new ResizeObserver(() => {
    if (!st.alive()) return;
    size = sphere.clientWidth;
  });
  ro.observe(sphere);
  st.cleanups.push(() => ro.disconnect());

  // El reloj es el video que está reproduciendo (en Safari, el MP4 de alfa que
  // añade el cargador). La velocidad (data-globe-speed) se aplica en setup().
  const clock = () => {
    const videos = st.videos();
    for (let i = 0; i < videos.length; i += 1) {
      const v = videos[i];
      if (!v.paused && !v.ended) return v.currentTime;
    }
    // Secuencia fijada: el globo espera quieto en su pose; el reloj es el video parado.
    return st.seq && st.seq.phase ? st.seq.time() : 0;
  };

  const place = (t) => {
    const half = size / 2;
    const center = lon0 + (360 / period) * t;
    data.forEach((d) => {
      const dl = (d.lon - center) * RAD;
      const lat = d.lat * RAD;
      const x = Math.cos(lat) * Math.sin(dl);
      const y = cosLat0 * Math.sin(lat) - sinLat0 * Math.cos(lat) * Math.cos(dl);
      const z = sinLat0 * Math.sin(lat) + cosLat0 * Math.cos(lat) * Math.cos(dl);
      const f = Math.max(0, Math.min(1, (z - 0.08) / 0.3));
      d.z = z;
      d.el.style.translate = `${(half + half * x).toFixed(1)}px ${(half - half * y).toFixed(1)}px`;
      if (f !== d.f) {
        d.f = f;
        d.el.style.setProperty('--f', f.toFixed(3));
      }
    });
  };

  pins.forEach((p) => p.classList.add('is-visible'));
  place(0);

  if (still) {
    // Pose fija del póster: etiquetas solo de los países que miran de frente.
    data.forEach((d) => d.z > 0.75 && d.el.classList.add('is-active'));
    return;
  }

  // Posiciones de cada fotograma mientras el globo está en pantalla.
  let raf = 0;
  const loop = () => {
    if (!st.alive()) return;
    st.seq?.tick();
    place(clock());
    raf = requestAnimationFrame(loop);
  };
  st.cleanups.push(() => cancelAnimationFrame(raf));
  st.onView = () => {
    cancelAnimationFrame(raf);
    if (st.active()) loop();
  };
  st.onView();

  // Etiquetas de país en país, saltando los que no miran de frente.
  let current = -1;
  st.interval(() => {
    if (!st.alive() || !st.active() || document.hidden) return;
    // Con secuencia, las etiquetas solo salen en el tramo lento.
    if (st.seq && st.seq.phase && st.seq.phase !== 'slow') return;
    for (let k = 1; k <= data.length; k += 1) {
      const i = (current + k) % data.length;
      if (data[i].f > 0.6) {
        current = i;
        const { el } = data[i];
        el.classList.add('is-active');
        st.timeout(() => el.classList.remove('is-active'), HOLD);
        return;
      }
    }
  }, interval);
}

function reveal(root, st) {
  const pins = [...root.querySelectorAll('.c-globe__pin')];
  if (!pins.length) return;
  if (root.dataset.globeTrack) revealSphere(root, pins, st);
  else revealFlat(root, pins, st);
}

// Se revela al asomar el bloque (umbral 0 + margen: un globo más alto que el
// viewport no queda oculto) y, aparte, se sigue si está en pantalla.
const states = new WeakMap();

const revealer = new IntersectionObserver(
  (entries) =>
    entries.forEach(({ target, isIntersecting }) => {
      if (!isIntersecting) return;
      revealer.unobserve(target);
      const st = states.get(target);
      if (st && st.alive()) reveal(target, st);
    }),
  { threshold: 0, rootMargin: '0px 0px -15% 0px' },
);

const viewer = new IntersectionObserver((entries) =>
  entries.forEach(({ target, isIntersecting }) => {
    const st = states.get(target);
    if (!st) return;
    if (!st.alive()) {
      viewer.unobserve(target);
      return;
    }
    st.inView = isIntersecting;
    st.onView?.();
  }),
);

// Velocidad del giro: playbackRate del video (data-globe-speed). El reloj de los
// pines es su currentTime, así que siguen sincronizados. Se aplica desde setup()
// (antes de que el cargador arranque el video, y aunque no haya países).
// defaultPlaybackRate sobrevive a recargas de la fuente; 'loadedmetadata' y 'play'
// (captura: no burbujean) cubren los videos que añade el cargador después.
function trackVideos(root, st) {
  const sphere = root.querySelector('.c-globe__sphere');
  if (!sphere) return;
  const base = Math.max(0.1, Math.min(2, Number(root.dataset.globeSpeed) || 1));
  st.rate = base;
  st.baseRate = base;
  let videos = [...sphere.querySelectorAll('video')];
  st.videos = () => videos;
  const applyRate = () => {
    // Sin secuencia y a 1x no hay nada que tocar (como siempre).
    if (!st.seq && st.rate === 1) return;
    videos.forEach((v) => {
      if (v.playbackRate !== st.rate) {
        v.defaultPlaybackRate = st.rate;
        v.playbackRate = st.rate;
      }
    });
  };
  st.applyRate = applyRate;
  applyRate();
  const mo = new MutationObserver(() => {
    videos = [...sphere.querySelectorAll('video')];
    applyRate();
  });
  mo.observe(sphere, { childList: true, subtree: true });
  st.cleanups.push(() => mo.disconnect());
  const onMeta = () => {
    applyRate();
    st.seq?.park();
  };
  // Si el cargador reanuda un video mientras la escena está cubierta, se vuelve a pausar.
  const onPlay = (e) => {
    applyRate();
    // Secuencia en espera: el cargador reproduce al acercarse, aquí se vuelve a parar.
    if (st.seq?.phase === 'wait') st.seq.park();
    if (st.covered && e.target instanceof HTMLVideoElement) {
      st.paused.add(e.target);
      e.target.pause();
    }
  };
  sphere.addEventListener('loadedmetadata', onMeta, true);
  sphere.addEventListener('play', onPlay, true);
  st.cleanups.push(() => {
    sphere.removeEventListener('loadedmetadata', onMeta, true);
    sphere.removeEventListener('play', onPlay, true);
  });
}

// Escena fijada (.is-pin-stage) tapada del todo por la tarjeta (.is-card-over):
// se marca .is-covered (CSS: visibility:hidden, fuera de tab y lectores) y se
// pausa el video y el ciclo de etiquetas. visibility:hidden no hace que el
// cargador deje de reproducir (su IntersectionObserver sigue viendo el globo),
// por eso el video se pausa aquí y se re-pausa si el cargador lo reanuda.
function watchCovered(root, st) {
  const stage = root.closest('.is-pin-stage');
  if (!stage) return;
  let card = stage.nextElementSibling;
  while (card && !card.classList.contains('is-card-over')) card = card.nextElementSibling;
  if (!card) return;
  st.paused = st.paused || new Set();
  const MARGIN = 32; // radio de las esquinas de la tarjeta: sin destello al taparse

  const apply = (covered) => {
    st.covered = covered;
    stage.classList.toggle('is-covered', covered);
    if (covered) {
      st.videos().forEach((v) => {
        if (!v.paused) {
          st.paused.add(v);
          v.pause();
        }
      });
    } else {
      st.paused.forEach((v) => v.isConnected && v.play()?.catch(() => {}));
      st.paused.clear();
    }
    st.onView?.();
  };

  let raf = 0;
  const check = () => {
    raf = 0;
    if (!st.alive()) return;
    const covered = card.getBoundingClientRect().top <= stage.getBoundingClientRect().top - MARGIN;
    if (covered !== st.covered) apply(covered);
  };
  const schedule = () => {
    if (!raf) raf = requestAnimationFrame(check);
  };
  window.addEventListener('scroll', schedule, { passive: true });
  window.addEventListener('resize', schedule, { passive: true });
  window.addEventListener('load', schedule);
  st.cleanups.push(() => {
    cancelAnimationFrame(raf);
    window.removeEventListener('scroll', schedule);
    window.removeEventListener('resize', schedule);
    window.removeEventListener('load', schedule);
    stage.classList.remove('is-covered');
  });
  check();
}

// Secuencia de la escena fijada (Home): 1) globo quieto en su pose (América de
// frente) al llegar; 2) la persona sigue bajando y la sección se fija con el globo
// COMPLETO en pantalla (--pin-offset = alto de ventana - alto de sección); 3) ya
// fijo, una vuelta completa rápida (por TIEMPO, no por scroll); 4) giro lento con
// los pines/etiquetas. Sin nuevo render: se gobierna el playbackRate del video de
// rotación constante (los pines usan su currentTime y siguen sincronizados).
// Solo con .is-pin-stage, data-globe-seq=1, >=768px y sin reduced-motion.
function setupSeq(root, st) {
  const stage = root.closest('.is-pin-stage');
  if (!stage || !root.dataset.globeTrack || root.dataset.globeSeq !== '1') return;
  if (document.body.classList.contains('elementor-editor-active')) return;
  const [lon0, , period] = root.dataset.globeTrack.split(',').map(Number);
  if (!Number.isFinite(lon0) || !(period > 0)) return;
  const frontAttr = parseFloat(root.dataset.globeFront);
  const front = Number.isFinite(frontAttr) ? frontAttr : -76;
  const t0 = (((((front - lon0) / 360) * period) % period) + period) % period;
  const slow = Math.max(0.05, Math.min(1, Number(root.dataset.globeSlow) || 0.11));
  const START = 2.5; // arranque desde parado: sube enseguida a velocidad de giro
  const END = 1.4; // velocidad al cerrar la vuelta rápida (luego decae al tramo lento)
  const DECAY = 380; // ms de la constante de decaimiento END -> slow
  // El video gira hacia el oeste (la longitud al frente aumenta): para que en el tramo
  // lento América cruce el frente de derecha a izquierda, la vuelta rápida se queda
  // LEAD grados antes de cerrar el círculo (más lo que recorre el frenado final).
  const LEAD = 30;
  const tailDeg = (END - slow) * (DECAY / 1000) * (360 / period);
  const pEnd = 1 - (LEAD + tailDeg) / 360;
  const FAST = Number(root.dataset.globeFast) || 6; // pico del giro rápido (1x = 45°/s con 8 s/vuelta)
  const smooth = (x) => {
    const c = Math.max(0, Math.min(1, x));
    return c * c * (3 - 2 * c);
  };
  const vids = () => st.videos();
  const main = () => vids().find((v) => v.readyState >= 1) || vids()[0];
  const seq = {
    phase: null,
    off: 0,
    prog: 0,
    last: -1,
    t0,
    time() {
      const v = main();
      return v ? v.currentTime : 0;
    },
    // Parar en la pose de partida.
    park() {
      if (seq.phase !== 'wait') return;
      vids().forEach((v) => {
        if (!v.paused) v.pause();
        if (Math.abs(v.currentTime - t0) > 0.02) v.currentTime = t0;
      });
    },
    set(phase) {
      seq.phase = phase;
      if (phase) root.dataset.globePhase = phase;
      else delete root.dataset.globePhase;
    },
    wait() {
      seq.set('wait');
      st.rate = slow;
      st.applyRate();
      seq.park();
    },
    spin() {
      seq.set('spin');
      seq.prog = 0;
      seq.last = -1;
      st.rate = slow;
      st.applyRate();
      vids().forEach((v) => v.play()?.catch(() => {}));
    },
    slowDown() {
      seq.set('slow');
      seq.decay = performance.now();
    },
    // Cada fotograma: avanza la vuelta y modula la velocidad. Arranque corto, pico
    // sostenido y frenado hasta END; ya en el tramo lento, END decae a "slow" en ~1 s.
    tick() {
      if (seq.phase === 'slow' && seq.decay) {
        const k = Math.exp(-(performance.now() - seq.decay) / DECAY);
        if (k < 0.01) seq.decay = 0;
        st.rate = slow + (END - slow) * (seq.decay ? k : 0);
        st.applyRate();
        return;
      }
      if (seq.phase !== 'spin') return;
      const t = seq.time();
      if (seq.last >= 0) {
        let d = t - seq.last;
        if (d < -period / 2) d += period; // salto del bucle
        if (d > 0) seq.prog += d;
      }
      seq.last = t;
      const p = seq.prog / period;
      if (p >= pEnd) {
        seq.slowDown();
        return;
      }
      const up = smooth(p / 0.05);
      const down = smooth((p / pEnd - 0.72) / 0.28);
      st.rate = START + (FAST - START) * up - (FAST - END) * down * up;
      st.applyRate();
    },
    // --pin-offset: la sección se fija cuando su borde inferior toca el de la ventana.
    measure() {
      stage.style.removeProperty('--pin-offset');
      if (!seqMq.matches) return;
      const top = parseFloat(getComputedStyle(stage).top) || 76;
      seq.off = Math.min(top, window.innerHeight - stage.offsetHeight);
      stage.style.setProperty('--pin-offset', `${seq.off.toFixed(1)}px`);
    },
  };
  st.seq = seq;

  let raf = 0;
  const check = () => {
    raf = 0;
    if (!st.alive() || !seq.phase) return;
    const top = stage.getBoundingClientRect().top;
    if (seq.phase === 'wait') {
      if (top <= seq.off + 1 && st.inView && !st.covered) seq.spin();
    } else if (top > seq.off + window.innerHeight * 0.25) {
      seq.wait(); // la persona volvió arriba: otra vez fase 1
    }
  };
  const schedule = () => {
    if (!raf) raf = requestAnimationFrame(check);
  };
  const remeasure = () => {
    if (!st.alive()) return;
    if (seq.phase) seq.measure();
    schedule();
  };
  const sync = () => {
    if (seqMq.matches) {
      seq.measure();
      if (!seq.phase) seq.wait();
    } else if (seq.phase) {
      // Pantalla estrecha o reduced-motion: sin secuencia, giro lento normal.
      seq.set(null);
      seq.measure();
      st.rate = st.baseRate;
      st.applyRate();
      vids().forEach((v) => v.play()?.catch(() => {}));
    }
    schedule();
  };
  const ro = new ResizeObserver(remeasure);
  ro.observe(stage);
  window.addEventListener('scroll', schedule, { passive: true });
  window.addEventListener('resize', remeasure, { passive: true });
  window.addEventListener('load', remeasure);
  seqMq.addEventListener('change', sync);
  document.fonts?.ready.then(remeasure);
  st.cleanups.push(() => {
    cancelAnimationFrame(raf);
    ro.disconnect();
    window.removeEventListener('scroll', schedule);
    window.removeEventListener('resize', remeasure);
    window.removeEventListener('load', remeasure);
    seqMq.removeEventListener('change', sync);
    stage.style.removeProperty('--pin-offset');
    delete root.dataset.globePhase;
  });
  sync();
}

function setup(root) {
  if (root.dataset.ready) return;
  root.dataset.ready = '1';
  root.classList.add('is-ready');
  const st = makeState(root);
  st.paused = new Set();
  trackVideos(root, st);
  watchCovered(root, st);
  setupSeq(root, st);
  st.cleanups.push(() => {
    revealer.unobserve(root);
    viewer.unobserve(root);
  });
  states.set(root, st);
  viewer.observe(root);
  revealer.observe(root);
}

const init = (scope = document) => scope.querySelectorAll?.('[data-consis-globe]').forEach(setup);

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => init());
else init();

window.addEventListener('elementor/frontend/init', () => {
  window.elementorFrontend?.hooks?.addAction('frontend/element_ready/consis-globe.default', ($el) => init($el[0]));
});
