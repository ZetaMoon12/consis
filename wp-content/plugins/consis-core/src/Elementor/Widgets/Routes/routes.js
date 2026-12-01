/**
 * Rutas: al entrar en pantalla se dibujan las líneas y flechas (transform) y
 * entran las cajas de origen y destino, escalonadas (tiempos en routes.scss).
 * Sin movimiento con reduced-motion, y sin animar en móvil si está apagado.
 */
const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
const mobileMq = window.matchMedia('(max-width: 767px)');

const observer = new IntersectionObserver(
  (entries) =>
    entries.forEach(({ target, isIntersecting }) => {
      if (!isIntersecting) return;
      observer.unobserve(target);
      // Un fotograma con el estado inicial pintado para que la transición arranque.
      requestAnimationFrame(() => requestAnimationFrame(() => target.classList.add('is-in')));
    }),
  { threshold: 0, rootMargin: '0px 0px -15% 0px' },
);

function setup(root) {
  if (root.dataset.ready || reduced.matches) return;
  if (mobileMq.matches && root.dataset.drawMobile === 'off') return;
  root.dataset.ready = '1';
  root.classList.add('is-ready');
  observer.observe(root);
}

const init = (scope = document) => scope.querySelectorAll?.('[data-routes-draw]').forEach(setup);

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => init());
else init();

window.addEventListener('elementor/frontend/init', () => {
  window.elementorFrontend?.hooks?.addAction('frontend/element_ready/consis-routes.default', ($el) => init($el[0]));
});
