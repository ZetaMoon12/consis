/**
 * Capas apiladas: entrada (is-pending -> sube cada capa) y bucle "sacar ficha"
 * (is-entered). El bucle solo corre con el widget en pantalla (is-offscreen lo
 * pausa). Con movimiento reducido, o en movil si el movimiento esta desactivado
 * (data-motion-mobile="off"), no se hace nada: queda el estado final estatico.
 */
const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
const mobile = window.matchMedia('(max-width: 767px)');

function init(root) {
  if (root.dataset.layersReady || reduced.matches || !('IntersectionObserver' in window)) return;
  if (mobile.matches && root.dataset.motionMobile === 'off') return;
  root.dataset.layersReady = '1';
  const rect = root.getBoundingClientRect();
  const visible = rect.top < window.innerHeight * 0.85 && rect.bottom > 0;
  let entered = false;
  const enter = () => {
    if (entered) return;
    entered = true;
    requestAnimationFrame(() => {
      root.classList.remove('is-pending');
      root.classList.add('is-entered');
    });
  };
  if (visible) enter(); // Ya visible: sin entrada, pero con bucle.
  else root.classList.add('is-pending');
  const io = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      root.classList.toggle('is-offscreen', !entry.isIntersecting);
      if (entry.isIntersecting) enter();
    });
  }, { threshold: 0, rootMargin: '0px 0px -15% 0px' });
  io.observe(root);
}

const run = () => document.querySelectorAll('.c-layers.is-animated').forEach(init);
run();
window.addEventListener('elementor/frontend/init', () => {
  window.elementorFrontend?.hooks?.addAction('frontend/element_ready/consis-stacked-layers.default', ($el) => {
    const root = ($el[0] || $el).querySelector('.c-layers.is-animated');
    if (root) init(root);
  });
});
