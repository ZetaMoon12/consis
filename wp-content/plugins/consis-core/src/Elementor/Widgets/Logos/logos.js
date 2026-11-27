/**
 * Logos: flechas que desplazan la fila (scroll nativo con snap, sin librerías).
 */
function setup(root) {
  if (root.dataset.ready) return;
  root.dataset.ready = '1';

  const track = root.querySelector('.c-logos__track');
  const prev = root.querySelector('.c-logos__arrow--prev');
  const next = root.querySelector('.c-logos__arrow--next');
  if (!track || !prev || !next) return;

  const update = () => {
    const max = track.scrollWidth - track.clientWidth - 2;
    prev.disabled = track.scrollLeft <= 2;
    next.disabled = track.scrollLeft >= max;
    const hide = max <= 0;
    prev.hidden = hide;
    next.hidden = hide;
  };

  const step = () => track.clientWidth * 0.8;
  prev.addEventListener('click', () => track.scrollBy({ left: -step() }));
  next.addEventListener('click', () => track.scrollBy({ left: step() }));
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
