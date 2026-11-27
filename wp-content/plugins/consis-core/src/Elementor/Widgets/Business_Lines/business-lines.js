/**
 * Líneas de negocio: un panel activo a la vez (clic, puntero o teclado).
 * Delegación en el documento para funcionar dentro del editor de Elementor.
 */
const HOVER = window.matchMedia('(hover: hover) and (pointer: fine) and (min-width: 768px)');

function activate(item) {
  const root = item.closest('[data-consis-lines]');
  if (!root || item.classList.contains('is-active')) return;

  root.querySelectorAll('.c-lines__item').forEach((el) => {
    const on = el === item;
    el.classList.toggle('is-active', on);
    el.querySelector('.c-lines__toggle')?.setAttribute('aria-expanded', String(on));
  });
}

document.addEventListener('click', (e) => {
  const toggle = e.target.closest?.('[data-consis-lines] .c-lines__toggle');
  if (toggle) activate(toggle.closest('.c-lines__item'));
});

document.addEventListener('pointerover', (e) => {
  if (!HOVER.matches) return;
  const item = e.target.closest?.('[data-consis-lines][data-trigger="hover"] .c-lines__item');
  if (item) activate(item);
});

document.addEventListener('focusin', (e) => {
  const toggle = e.target.closest?.('[data-consis-lines] .c-lines__toggle');
  if (toggle && HOVER.matches) activate(toggle.closest('.c-lines__item'));
});
