/**
 * Listado de casos: el acordeón es <details> nativo; aquí se añade
 * "uno abierto a la vez", animación de altura, filtros y video ligero.
 * Delegación en el documento para que funcione tras re-render del editor.
 */
const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');

function animate(details, open) {
  const panel = details.querySelector('.c-case__panel');
  if (!panel || reduced.matches || !panel.animate) {
    details.open = open;
    return;
  }
  if (open) {
    details.open = true;
    const h = panel.scrollHeight;
    panel.animate([{ height: '0px', opacity: 0 }, { height: `${h}px`, opacity: 1 }], { duration: 420, easing: 'cubic-bezier(.2,.7,.2,1)' });
  } else {
    const h = panel.scrollHeight;
    const anim = panel.animate([{ height: `${h}px`, opacity: 1 }, { height: '0px', opacity: 0 }], { duration: 320, easing: 'ease-in' });
    anim.onfinish = () => { details.open = false; };
  }
}

document.addEventListener('click', (event) => {
  const summary = event.target.closest?.('.c-case-list .c-case__head');
  if (!summary) return;
  const details = summary.parentElement;
  const root = details.closest('.c-case-list');
  event.preventDefault();
  const open = !details.open;
  if (open && root?.dataset.single === 'true') {
    root.querySelectorAll('.c-case[open]').forEach((other) => other !== details && animate(other, false));
  }
  animate(details, open);
  if (open) {
    setTimeout(() => {
      const top = details.getBoundingClientRect().top;
      if (top < 0) details.scrollIntoView({ behavior: reduced.matches ? 'auto' : 'smooth', block: 'start' });
    }, 340);
  }
});

// Filtros por país y ramo.
document.addEventListener('change', (event) => {
  const select = event.target.closest?.('.c-case-list [data-filter]');
  if (!select) return;
  const root = select.closest('.c-case-list');
  const active = [...root.querySelectorAll('[data-filter]')].map((s) => [s.dataset.filter, s.value]).filter(([, v]) => v);
  let shown = 0;
  root.querySelectorAll('.c-case').forEach((item) => {
    const ok = active.every(([key, value]) => (item.dataset[key] || '').split(' ').includes(value));
    item.hidden = !ok;
    shown += ok ? 1 : 0;
  });
  const count = root.querySelector('.c-case-list__count');
  if (count) count.textContent = active.length ? `${shown} ${shown === 1 ? 'caso' : 'casos'}` : '';
});

// Video ligero: crea el iframe o <video> al pulsar.
document.addEventListener('click', (event) => {
  const button = event.target.closest?.('.c-case__play');
  if (!button) return;
  const box = button.closest('.c-case__video');
  const { embed, file } = box.dataset;
  let el;
  if (embed) {
    el = document.createElement('iframe');
    el.src = embed;
    el.allow = 'autoplay; fullscreen; picture-in-picture';
    el.title = 'Video del caso';
  } else if (file) {
    el = document.createElement('video');
    el.src = file;
    el.controls = true;
    el.autoplay = true;
  }
  if (el) {
    box.replaceChildren(el);
    el.focus?.();
  }
});

// Enlace con ancla (#case-slug): abre ese caso al cargar.
function openFromHash() {
  const id = decodeURIComponent(window.location.hash.slice(1));
  if (!id.startsWith('case-')) return;
  const details = document.getElementById(id);
  if (!details || !details.classList.contains('c-case')) return;
  const root = details.closest('.c-case-list');
  if (root?.dataset.single === 'true') root.querySelectorAll('.c-case[open]').forEach((o) => { o.open = false; });
  details.open = true;
  details.scrollIntoView({ block: 'start' });
}
openFromHash();
window.addEventListener('hashchange', openFromHash);
