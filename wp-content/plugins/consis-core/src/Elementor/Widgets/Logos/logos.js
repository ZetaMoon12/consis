/**
 * Logos: flechas que desplazan la fila (scroll nativo con snap, sin librerías) y,
 * con data-marquee="px/s", desplazamiento automático continuo (AE: ~100 px/s):
 * la fila se duplica (clones aria-hidden e inert) y se anima solo transform con
 * CSS, en bucle sin salto. Con data-marquee-arrows las flechas empujan la tira
 * un logo (propiedad `translate` con transición de 400 ms, que se suma a la
 * animación de transform) y después se funde el desplazamiento en la fase de la
 * animación, de modo que el bucle sigue sin saltos. Se pausa con el cursor, el foco, fuera de pantalla y
 * con el botón de pausa. Con reduced-motion o "Animar en mobile" apagado no se
 * activa y las flechas siguen como antes.
 */
const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
const mobileMq = window.matchMedia('(max-width: 767px)');
const REF_WIDTH = 1200;

function setupMarquee(root, track) {
  const viewport = root.querySelector('.c-logos__viewport');
  const toggle = root.querySelector('.c-logos__toggle');
  const base = Number(root.dataset.marquee);
  if (!viewport || !toggle || !base || reduced.matches) return false;
  if (mobileMq.matches && root.dataset.motionMobile === 'off') return false;

  const originals = [...track.children];
  if (!originals.length) return false;

  const build = () => {
    cancelNudge();
    track.querySelectorAll('.c-logos__item--clone').forEach((el) => el.remove());
    root.classList.remove('is-marquee');
    const vw = viewport.clientWidth;
    const style = getComputedStyle(track);
    const gap = parseFloat(style.columnGap) || 0;
    const per = Number(getComputedStyle(root).getPropertyValue('--logos-per-row')) || 6;
    const col = (vw - (per - 1) * gap) / per;
    const set = originals.length * (col + gap);
    if (vw <= 0 || set <= 0) return;

    const copies = Math.ceil(vw / set) + 2;
    for (let c = 1; c < copies; c += 1) {
      originals.forEach((li) => {
        const clone = li.cloneNode(true);
        clone.classList.add('c-logos__item--clone');
        clone.setAttribute('aria-hidden', 'true');
        clone.setAttribute('inert', '');
        clone.querySelectorAll('a, button').forEach((el) => el.setAttribute('tabindex', '-1'));
        track.appendChild(clone);
      });
    }
    const speed = base * Math.min(1, Math.max(0.3, vw / REF_WIDTH));
    root.style.setProperty('--marquee-col', `${col.toFixed(2)}px`);
    root.style.setProperty('--marquee-gap', `${gap}px`);
    root.style.setProperty('--marquee-shift', `${set.toFixed(2)}px`);
    root.style.setProperty('--marquee-dur', `${(set / speed).toFixed(2)}s`);
    track.scrollLeft = 0;
    track.style.transition = 'none';
    track.style.translate = '';
    root.classList.add('is-marquee');
  };

  // Empuja la tira un logo hacia atrás (-1) o adelante (1) sin romper el bucle.
  // Con un nudge en curso se acumula como máximo un clic pendiente.
  let busy = false;
  let pending = 0;
  let safetyTimer = 0;
  let endHandler = null;
  const cancelNudge = () => {
    clearTimeout(safetyTimer);
    if (endHandler) track.removeEventListener('transitionend', endHandler);
    endHandler = null;
    pending = 0;
    busy = false;
    track.style.transition = 'none';
    track.style.translate = '';
  };
  const nudge = (dir) => {
    if (busy) {
      pending = dir;
      return;
    }
    const anim = track.getAnimations().find((a) => a.animationName === 'c-logos-marquee');
    const dur = anim?.effect?.getComputedTiming().duration;
    const step = (parseFloat(root.style.getPropertyValue('--marquee-col')) || 0) + (parseFloat(root.style.getPropertyValue('--marquee-gap')) || 0);
    const set = parseFloat(root.style.getPropertyValue('--marquee-shift')) || 0;
    if (!anim || !dur || !step || !set) return;
    const shiftTime = (ms) => {
      const cur = Number(anim.currentTime);
      if (anim.currentTime == null || !Number.isFinite(cur)) return;
      anim.currentTime = (((cur + ms) % dur) + dur) % dur;
    };
    const ms = (step / set) * dur;
    busy = true;
    track.style.transition = 'none';
    if (dir < 0) {
      // Retrasa la fase un logo (el contenido salta a la derecha) y compensa con translate: visualmente igual.
      shiftTime(-ms);
      track.style.translate = `${-step}px 0`;
    }
    void track.offsetWidth;
    track.style.transition = 'translate 400ms cubic-bezier(0.22, 1, 0.36, 1)';
    track.style.translate = dir < 0 ? '0 0' : `${-step}px 0`;
    let done = false;
    const finish = () => {
      if (done) return;
      done = true;
      clearTimeout(safetyTimer);
      track.removeEventListener('transitionend', onEnd);
      endHandler = null;
      if (dir > 0) {
        track.style.transition = 'none';
        shiftTime(ms);
        track.style.translate = '0 0';
      }
      busy = false;
      if (pending) {
        const next = pending;
        pending = 0;
        nudge(next);
      }
    };
    const onEnd = (e) => {
      if (e.target === track && e.propertyName === 'translate') finish();
    };
    endHandler = onEnd;
    track.addEventListener('transitionend', onEnd);
    safetyTimer = setTimeout(finish, 480);
  };
  root._logosNudge = root.dataset.marqueeArrows === 'yes' ? nudge : null;

  build();
  toggle.hidden = false;
  toggle.addEventListener('click', () => {
    const held = root.classList.toggle('is-held');
    toggle.setAttribute('aria-pressed', String(held));
  });
  // Un foco que desplace el visor (overflow oculto) no debe descentrar la fila.
  viewport.addEventListener('scroll', () => (viewport.scrollLeft = 0), { passive: true });

  let timer = 0;
  let width = viewport.clientWidth;
  let disposed = false;
  let io = null;
  let ro = null;
  const dispose = () => {
    if (disposed) return;
    disposed = true;
    clearTimeout(timer);
    cancelNudge();
    io?.disconnect();
    ro?.disconnect();
    window.removeEventListener('resize', checkAlive);
  };
  function checkAlive() {
    if (!root.isConnected) dispose();
  }
  io = new IntersectionObserver(([entry]) => {
    if (!root.isConnected) return dispose();
    root.classList.toggle('is-offscreen', !entry.isIntersecting);
  });
  io.observe(root);

  ro = new ResizeObserver(() => {
    if (!root.isConnected) return dispose();
    if (viewport.clientWidth === width) return;
    width = viewport.clientWidth;
    clearTimeout(timer);
    timer = setTimeout(build, 150);
  });
  ro.observe(viewport);
  window.addEventListener('resize', checkAlive, { passive: true });
  return true;
}

function setup(root) {
  if (root.dataset.ready) return;
  root.dataset.ready = '1';

  const track = root.querySelector('.c-logos__track');
  const prev = root.querySelector('.c-logos__arrow--prev');
  const next = root.querySelector('.c-logos__arrow--next');
  if (!track || !prev || !next) return;
  const marquee = setupMarquee(root, track);

  const update = () => {
    if (!root.isConnected) {
      window.removeEventListener('resize', update);
      return;
    }
    const max = track.scrollWidth - track.clientWidth - 2;
    prev.disabled = track.scrollLeft <= 2;
    next.disabled = track.scrollLeft >= max;
    if (marquee) {
      // Con marquee las flechas empujan la tira (si están activadas) y nunca se deshabilitan.
      const show = Boolean(root._logosNudge);
      prev.disabled = false;
      next.disabled = false;
      prev.hidden = !show;
      next.hidden = !show;
      return;
    }
    const hide = max <= 0;
    prev.hidden = hide;
    next.hidden = hide;
  };

  const step = () => track.clientWidth * 0.8;
  prev.addEventListener('click', () => (marquee ? root._logosNudge?.(-1) : track.scrollBy({ left: -step() })));
  next.addEventListener('click', () => (marquee ? root._logosNudge?.(1) : track.scrollBy({ left: step() })));
  track.addEventListener('scroll', update, { passive: true });
  window.addEventListener('resize', update, { passive: true });
  update();
}

const init = (scope = document) => scope.querySelectorAll?.('[data-consis-logos]').forEach(setup);

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => init());
else init();

window.addEventListener('elementor/frontend/init', () => {
  window.elementorFrontend?.hooks?.addAction('frontend/element_ready/consis-logos.default', ($el) => init($el[0]));
});
