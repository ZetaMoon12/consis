/**
 * Acordeón FAQ: delegación de eventos en el documento, así funciona también
 * con widgets que el editor de Elementor vuelve a renderizar.
 */
function toggle(button) {
  const item = button.closest('.c-faq__item');
  const root = button.closest('.c-faq');
  if (!item || !root) return;

  const open = button.getAttribute('aria-expanded') !== 'true';

  if (open && root.dataset.single === 'true') {
    root.querySelectorAll('.c-faq__item.is-open').forEach((other) => {
      if (other === item) return;
      other.classList.remove('is-open');
      other.querySelector('.c-faq__question')?.setAttribute('aria-expanded', 'false');
    });
  }

  item.classList.toggle('is-open', open);
  button.setAttribute('aria-expanded', String(open));
}

document.addEventListener('click', (event) => {
  const button = event.target.closest?.('.c-faq__question');
  if (button) toggle(button);
});

// Teclado: flechas, Inicio y Fin entre preguntas del mismo FAQ.
document.addEventListener('keydown', (event) => {
  const button = event.target.closest?.('.c-faq__question');
  if (!button || !['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) return;

  const buttons = [...button.closest('.c-faq').querySelectorAll('.c-faq__question')];
  const i = buttons.indexOf(button);
  const next = {
    ArrowDown: buttons[(i + 1) % buttons.length],
    ArrowUp: buttons[(i - 1 + buttons.length) % buttons.length],
    Home: buttons[0],
    End: buttons[buttons.length - 1],
  }[event.key];

  event.preventDefault();
  next?.focus();
});
