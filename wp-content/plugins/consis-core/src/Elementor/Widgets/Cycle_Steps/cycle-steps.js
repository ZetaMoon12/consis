/**
 * Pasos en ciclo: la entrada (anillo, arcos, nodos y textos) se dispara al hacerse visible.
 * Sin JS, con "reducir movimiento" o en el editor de Elementor todo se ve de inmediato.
 */
const setup = (root) => {
  if (root.dataset.cycle !== 'anim' || root.hasAttribute('data-cycle-ready')) return;
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  if (document.body.classList.contains('elementor-editor-active')) return;

  root.setAttribute('data-cycle-ready', '');

  if (!('IntersectionObserver' in window)) {
    root.classList.add('is-in');
    return;
  }

  const io = new IntersectionObserver(
    (entries) => {
      if (!entries.some((entry) => entry.isIntersecting)) return;
      root.classList.add('is-in');
      io.disconnect();
    },
    { threshold: 0.25 },
  );
  io.observe(root);
};

const init = (scope = document) => scope.querySelectorAll?.('.c-cycle[data-cycle]').forEach(setup);

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => init());
else init();

window.addEventListener('elementor/frontend/init', () => {
  window.elementorFrontend?.hooks?.addAction('frontend/element_ready/consis-cycle-steps.default', ($el) => init($el[0]));
});
