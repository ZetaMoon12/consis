/**
 * Contadores animados: [data-counter] con data-to, data-from, data-decimals y
 * data-duration (ms). Empiezan al entrar en pantalla. Con reduced-motion se
 * muestra el valor final. Se reinicia en el editor de Elementor.
 */
const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function format(value, decimals) {
  return value.toLocaleString('es', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
}

function run(el) {
  if (el.dataset.counterDone) return;
  el.dataset.counterDone = '1';

  const to = Number(el.dataset.to);
  const from = Number(el.dataset.from || 0);
  const decimals = Number(el.dataset.decimals || 0);
  const duration = Number(el.dataset.duration || 1600);

  if (reduced || !Number.isFinite(to)) {
    el.textContent = format(to, decimals);
    return;
  }

  const start = performance.now();
  const tick = (now) => {
    const t = Math.min(1, (now - start) / duration);
    const eased = 1 - (1 - t) ** 3;
    el.textContent = format(from + (to - from) * eased, decimals);
    if (t < 1) requestAnimationFrame(tick);
  };
  requestAnimationFrame(tick);
}

const observer = new IntersectionObserver(
  (entries) =>
    entries.forEach(({ target, isIntersecting }) => {
      if (isIntersecting) {
        run(target);
        observer.unobserve(target);
      }
    }),
  { threshold: 0.4 },
);

export function init(root = document) {
  root.querySelectorAll?.('[data-counter]').forEach((el) => {
    if (!el.dataset.counterDone) {
      el.textContent = format(Number(el.dataset.from || 0), Number(el.dataset.decimals || 0));
      observer.observe(el);
    }
  });
}

let hooked = false;
function hookEditor() {
  const ef = window.elementorFrontend;
  if (hooked || !ef?.hooks || !ef.isEditMode?.()) return;
  hooked = true;
  ef.hooks.addAction('frontend/element_ready/global', ($scope) => init($scope[0]));
}

if (window.elementorFrontend?.hooks) hookEditor();
window.addEventListener('elementor/frontend/init', hookEditor);
window.jQuery?.(window).on('elementor/frontend/init', hookEditor);

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => init());
else init();
