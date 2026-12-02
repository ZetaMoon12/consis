/**
 * Galería en carrusel: Swiper con ancho de slide automático (lo fija el CSS)
 * para que la foto siguiente asome cortada por el borde de la ventana.
 */
import Swiper from 'swiper';
import { A11y, FreeMode, Keyboard } from 'swiper/modules';

const mount = (root) => {
  if (root.dataset.ready) return;
  const el = root.querySelector('.swiper');
  if (!el) return;
  root.dataset.ready = '1';

  new Swiper(el, {
    modules: [Keyboard, A11y, FreeMode],
    slidesPerView: 'auto',
    spaceBetween: 0,
    watchOverflow: true,
    freeMode: { enabled: true, sticky: false },
    keyboard: { enabled: true, onlyInViewport: true },
    a11y: { slideRole: 'listitem', containerRole: null },
  });
};

const init = (scope = document) => scope.querySelectorAll?.('.c-pcar[data-consis-pcar]').forEach(mount);

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => init());
else init();

window.addEventListener('elementor/frontend/init', () => {
  window.elementorFrontend?.hooks?.addAction('frontend/element_ready/consis-photo-carousel.default', ($el) => init($el[0]));
});
