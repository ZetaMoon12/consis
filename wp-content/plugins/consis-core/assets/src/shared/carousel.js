/**
 * Carrusel con Swiper compartido por los widgets (Carrusel de tarjetas,
 * Grid de funcionalidades…). Vite lo separa en un chunk común: si una página
 * usa varios de estos widgets, Swiper se descarga una sola vez.
 */
import Swiper from 'swiper';
import { A11y, Keyboard, Navigation } from 'swiper/modules';
import { addPauseToggle } from './pause-toggle.js';

/**
 * @param {HTMLElement} root   Raíz del widget (lleva data-consis-carousel con la config JSON).
 * @param {string}      prefix Prefijo BEM de las flechas (p. ej. 'c-carousel').
 */
export function mountCarousel(root, prefix) {
  if (root.dataset.ready) return null;
  root.dataset.ready = '1';

  let cfg = {};
  try {
    cfg = JSON.parse(root.dataset.consisCarousel || '{}') || {};
  } catch (e) {
    /* configuración inválida: valores por defecto */
  }
  const el = root.querySelector('.swiper');
  if (!el) return null;

  const swiper = new Swiper(el, {
    modules: [Navigation, Keyboard, A11y],
    slidesPerView: cfg.mobile ?? 1.15,
    spaceBetween: cfg.space ?? 20,
    watchOverflow: true,
    keyboard: { enabled: true, onlyInViewport: true },
    a11y: { prevSlideMessage: 'Anterior', nextSlideMessage: 'Siguiente', slideRole: 'listitem', containerRole: null },
    navigation: {
      prevEl: root.querySelector(`.${prefix}__arrow--prev`),
      nextEl: root.querySelector(`.${prefix}__arrow--next`),
      disabledClass: 'is-disabled',
    },
    breakpoints: {
      768: { slidesPerView: cfg.tablet ?? 2.3 },
      1025: { slidesPerView: cfg.desktop ?? 3.6 },
    },
  });

  if (cfg.autoplay) startAutoplay(swiper, root, cfg.autoplay, prefix);
  return swiper;
}

/**
 * Avance automático opcional (cfg.autoplay = { speed, pause } en ms): un paso
 * de `speed` ms, `pause` ms de espera y vuelta al principio al llegar al final.
 * Se detiene con el cursor encima, con el foco dentro, al tocar, con la
 * pestaña oculta o la sección fuera de pantalla, y no arranca con
 * prefers-reduced-motion. Un botón de pausa (WCAG 2.2.2) lo detiene y reanuda.
 * Si Elementor re-renderiza el widget (la raíz deja de estar conectada) se
 * liberan observers, temporizadores y listeners.
 */
function startAutoplay(swiper, root, { speed = 800, pause = 1400 }, prefix) {
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
  if (reduced.matches) return;

  let timer = 0;
  let visible = false;
  let hovered = false;
  let focused = false;
  let stopped = false; // el usuario tocó/arrastró: no se reanuda solo
  let userPaused = false; // botón de pausa
  let toggle = null;
  let disposed = false;

  const clear = () => {
    clearTimeout(timer);
    timer = 0;
  };
  const dispose = () => {
    if (disposed) return;
    disposed = true;
    clear();
    io.disconnect();
    document.removeEventListener('visibilitychange', schedule);
    reduced.removeEventListener?.('change', onReduced);
    toggle?.destroy();
    if (!swiper.destroyed) swiper.destroy(true, true);
  };
  const alive = () => {
    if (disposed) return false;
    if (!root.isConnected) {
      dispose();
      return false;
    }
    return true;
  };
  const step = () => {
    if (!alive() || swiper.destroyed) return;
    if (swiper.isEnd) swiper.slideTo(0, Math.min(1200, speed * 1.5));
    else swiper.slideNext(speed);
    schedule();
  };
  function schedule() {
    if (!alive()) return;
    clear();
    if (visible && !hovered && !focused && !stopped && !userPaused && !document.hidden && !reduced.matches) timer = setTimeout(step, pause + speed);
  }
  function onReduced() {
    if (!alive()) return;
    if (reduced.matches) {
      clear();
      toggle?.destroy();
      toggle = null;
    }
    schedule();
  }

  const io = new IntersectionObserver(([entry]) => {
    if (!alive()) return;
    visible = entry.isIntersecting;
    schedule();
  }, { threshold: 0.3 });
  io.observe(root);

  // Botón de pausa: junto a las flechas si existen; si no, bajo el carrusel.
  const arrows = root.querySelector(`.${prefix}__arrows`);
  const viewport = root.querySelector('.swiper');
  toggle = addPauseToggle({
    target: arrows || viewport,
    place: arrows ? 'append' : 'after',
    onChange: (paused) => {
      userPaused = paused;
      if (paused) clear();
      else {
        stopped = false;
        schedule();
      }
    },
  });
  if (!arrows) toggle.button.classList.add('c-pause--block');

  root.addEventListener('pointerenter', (e) => {
    if (e.pointerType === 'mouse') {
      hovered = true;
      clear();
    }
  });
  root.addEventListener('pointerleave', () => {
    hovered = false;
    schedule();
  });
  root.addEventListener('focusin', (e) => {
    if (e.target.closest?.('.c-pause')) return;
    focused = true;
    clear();
  });
  root.addEventListener('focusout', () => {
    focused = false;
    schedule();
  });
  root.addEventListener('touchstart', (e) => {
    if (e.target.closest?.('.c-pause')) return;
    stopped = true;
    toggle?.set(true);
    userPaused = true;
    clear();
  }, { passive: true });
  document.addEventListener('visibilitychange', schedule);
  reduced.addEventListener?.('change', onReduced);
}



/**
 * Inicializa todos los carruseles de un selector y los re-renderizados por Elementor.
 */
export function autoMount(selector, prefix, widgetName) {
  const init = (scope = document) => scope.querySelectorAll?.(selector).forEach((root) => mountCarousel(root, prefix));

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => init());
  else init();

  window.addEventListener('elementor/frontend/init', () => {
    window.elementorFrontend?.hooks?.addAction(`frontend/element_ready/${widgetName}.default`, ($el) => init($el[0]));
  });
}
