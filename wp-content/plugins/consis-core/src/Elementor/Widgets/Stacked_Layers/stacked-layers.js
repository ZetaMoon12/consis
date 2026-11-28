/**
 * Capas apiladas: marca el widget como pendiente y lo "apila" al entrar en
 * pantalla. Sin IntersectionObserver o con movimiento reducido, se muestra tal cual.
 */
const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function init(root) {
  if (root.dataset.layersReady || reduced || !('IntersectionObserver' in window)) return;
  root.dataset.layersReady = '1';
  const rect = root.getBoundingClientRect();
  if (rect.top < window.innerHeight * 0.85 && rect.bottom > 0) return; // Ya visible: sin animación.
  root.classList.add('is-pending');
  const io = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (!entry.isIntersecting) return;
      requestAnimationFrame(() => root.classList.remove('is-pending'));
      io.disconnect();
    });
  }, { threshold: 0.25 });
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
