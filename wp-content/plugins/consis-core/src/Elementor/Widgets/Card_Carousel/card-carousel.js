/**
 * Carrusel de tarjetas con Swiper (empaquetado solo en este widget).
 */
import Swiper from 'swiper';
import { A11y, Keyboard, Navigation } from 'swiper/modules';

function setup(root) {
  if (root.dataset.ready) return;
  root.dataset.ready = '1';

  const cfg = JSON.parse(root.dataset.consisCarousel || '{}');
  const el = root.querySelector('.c-carousel__viewport');
  if (!el) return;

  // eslint-disable-next-line no-new
  new Swiper(el, {
    modules: [Navigation, Keyboard, A11y],
    slidesPerView: cfg.mobile ?? 1.15,
    spaceBetween: cfg.space ?? 20,
    watchOverflow: true,
    keyboard: { enabled: true, onlyInViewport: true },
    a11y: { prevSlideMessage: 'Anterior', nextSlideMessage: 'Siguiente', slideRole: 'listitem', containerRole: null },
    navigation: {
      prevEl: root.querySelector('.c-carousel__arrow--prev'),
      nextEl: root.querySelector('.c-carousel__arrow--next'),
      disabledClass: 'is-disabled',
    },
    breakpoints: {
      768: { slidesPerView: cfg.tablet ?? 2.3 },
      1025: { slidesPerView: cfg.desktop ?? 3.6 },
    },
  });
}

const init = (scope = document) => scope.querySelectorAll?.('[data-consis-carousel]').forEach(setup);

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => init());
else init();

window.addEventListener('elementor/frontend/init', () => {
  window.elementorFrontend?.hooks?.addAction('frontend/element_ready/consis-card-carousel.default', ($el) => init($el[0]));
});
