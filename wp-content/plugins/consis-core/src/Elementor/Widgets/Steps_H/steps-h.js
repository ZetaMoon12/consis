/**
 * Pasos 1-5: un paso abierto a la vez; avance automático opcional que se
 * detiene cuando el usuario interactúa o con prefers-reduced-motion. Un botón
 * de pausa (WCAG 2.2.2) detiene y reanuda el avance; un clic en un paso lo
 * pausa y deja el botón para volver a activarlo.
 */
import { addPauseToggle } from '../../../../assets/src/shared/pause-toggle.js';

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
  list.consisPause?.(true);
  activate(toggle.closest('.c-steps-h__item'));
});

function setup(list) {
  if (list.dataset.ready) return;
  list.dataset.ready = '1';

  const interval = Number(list.dataset.consisStepsH);
  if (!interval || reduced) return;
  if (!list.querySelector('.c-steps-h__item')) return;

  let timer = 0;
  let io = null;
  let toggle = null;
  let disposed = false;

  const dispose = () => {
    if (disposed) return;
    disposed = true;
    clearInterval(timer);
    io?.disconnect();
    toggle?.destroy();
    delete list.consisPause;
  };
  const tick = () => {
    if (disposed) return;
    if (!list.isConnected) {
      dispose();
      return;
    }
    if (list.dataset.userStopped || list.dataset.paused) return;
    const items = [...list.querySelectorAll('.c-steps-h__item')];
    if (!items.length) return;
    const i = items.findIndex((el) => el.classList.contains('is-active'));
    activate(items[(i + 1) % items.length]);
  };

  io = new IntersectionObserver(([entry]) => {
    if (!list.isConnected) {
      dispose();
      return;
    }
    clearInterval(timer);
    if (entry.isIntersecting) timer = setInterval(tick, interval);
  });
  io.observe(list);

  // Botón de pausa, tras la lista de pasos.
  toggle = addPauseToggle({
    target: list,
    onChange: (paused) => {
      if (paused) list.dataset.userStopped = '1';
      else delete list.dataset.userStopped;
    },
  });
  toggle.button.classList.add('c-pause--block');
  list.consisPause = (paused) => {
    if (paused) list.dataset.userStopped = '1';
    else delete list.dataset.userStopped;
    toggle.set(paused);
  };

  // Pausa mientras el cursor o el foco están dentro (no el del botón de pausa).
  const pause = () => (list.dataset.paused = '1');
  const resume = () => delete list.dataset.paused;
  list.addEventListener('pointerenter', (e) => e.pointerType === 'mouse' && pause());
  list.addEventListener('pointerleave', resume);
  list.addEventListener('focusin', pause);
  list.addEventListener('focusout', resume);
}

const init = (scope = document) => scope.querySelectorAll?.('[data-consis-steps-h]').forEach(setup);

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => init());
else init();

window.addEventListener('elementor/frontend/init', () => {
  window.elementorFrontend?.hooks?.addAction('frontend/element_ready/consis-steps-h.default', ($el) => init($el[0]));
});
