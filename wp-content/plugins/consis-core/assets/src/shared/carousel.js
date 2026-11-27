/**
 * Carrusel con Swiper compartido por los widgets (Carrusel de tarjetas,
 * Grid de funcionalidades…). Vite lo separa en un chunk común: si una página
 * usa varios de estos widgets, Swiper se descarga una sola vez.
 */
import Swiper from 'swiper';
import { A11y, Keyboard, Navigation } from 'swiper/modules';

/**
 * @param {HTMLElement} root   Raíz del widget (lleva data-consis-carousel con la config JSON).
 * @param {string}      prefix Prefijo BEM de las flechas (p. ej. 'c-carousel').
 */
export function mountCarousel(root, prefix) {
  if (root.dataset.ready) return null;
  root.dataset.ready = '1';

  const cfg = JSON.parse(root.dataset.consisCarousel || '{}');
  const el = root.querySelector('.swiper');
  if (!el) return null;

  return new Swiper(el, {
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
