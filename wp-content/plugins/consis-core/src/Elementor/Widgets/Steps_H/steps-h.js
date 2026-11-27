/**
 * Pasos 1-5: un paso abierto a la vez; avance automático opcional que se
 * detiene cuando el usuario interactúa o con prefers-reduced-motion.
 */
const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function activate(item) {
  const list = item.closest('[data-consis-steps-h]');
  if (!list) return;
  list.querySelectorAll('.c-steps-h__item').forEach((el) => {
    const on = el === item;
    el.classList.toggle('is-active', on);
    el.querySelector('.c-steps-h__toggle')?.setAttribute('aria-expanded', String(on));
  });
}

document.addEventListener('click', (e) => {
  const toggle = e.target.closest?.('[data-consis-steps-h] .c-steps-h__toggle');
  if (!toggle) return;
  const list = toggle.closest('[data-consis-steps-h]');
  list.dataset.userStopped = '1';
  activate(toggle.closest('.c-steps-h__item'));
});

function setup(list) {
  if (list.dataset.ready) return;
  list.dataset.ready = '1';

  const interval = Number(list.dataset.consisStepsH);
  if (!interval || reduced) return;

  let timer;
  const tick = () => {
    if (list.dataset.userStopped) return;
    const items = [...list.querySelectorAll('.c-steps-h__item')];
    const i = items.findIndex((el) => el.classList.contains('is-active'));
    activate(items[(i + 1) % items.length]);
  };

  new IntersectionObserver(([entry]) => {
    clearInterval(timer);
    if (entry.isIntersecting) timer = setInterval(tick, interval);
  }).observe(list);

  list.addEventListener('pointerenter', () => (list.dataset.userStopped = '1'));
  list.addEventListener('focusin', () => (list.dataset.userStopped = '1'));
}

const init = (scope = document) => scope.querySelectorAll?.('[data-consis-steps-h]').forEach(setup);

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => init());
else init();

window.addEventListener('elementor/frontend/init', () => {
  window.elementorFrontend?.hooks?.addAction('frontend/element_ready/consis-steps-h.default', ($el) => init($el[0]));
});
