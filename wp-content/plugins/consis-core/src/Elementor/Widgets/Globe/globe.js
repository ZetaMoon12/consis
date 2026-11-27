/**
 * Globo de presencia: los países aparecen uno a uno cuando el globo entra en
 * pantalla. Con reduced-motion se muestran todos a la vez.
 */
const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// Los puntos aparecen en secuencia y luego las etiquetas se muestran de una
// en una, en bucle (como en la animación de referencia), sin superponerse.
function reveal(root) {
  const pins = [...root.querySelectorAll('.c-globe__pin')];
  const interval = Number(root.dataset.consisGlobe) || 1400;
  if (!pins.length) return;

  if (reduced) {
    pins.forEach((p) => p.classList.add('is-visible', 'is-active'));
    return;
  }

  pins.forEach((p, i) => setTimeout(() => p.classList.add('is-visible'), 120 * i));

  let current = -1;
  const next = () => {
    pins[current]?.classList.remove('is-active');
    current = (current + 1) % pins.length;
    pins[current].classList.add('is-active');
  };
  setTimeout(() => {
    next();
    setInterval(next, interval);
  }, 120 * pins.length + 200);
}

const observer = new IntersectionObserver(
  (entries) =>
    entries.forEach(({ target, isIntersecting }) => {
      if (isIntersecting) {
        reveal(target);
        observer.unobserve(target);
      }
    }),
  { threshold: 0.35 },
);

function setup(root) {
  if (root.dataset.ready) return;
  root.dataset.ready = '1';
  root.classList.add('is-ready');
  observer.observe(root);
}

const init = (scope = document) => scope.querySelectorAll?.('[data-consis-globe]').forEach(setup);

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => init());
else init();

window.addEventListener('elementor/frontend/init', () => {
  window.elementorFrontend?.hooks?.addAction('frontend/element_ready/consis-globe.default', ($el) => init($el[0]));
});
