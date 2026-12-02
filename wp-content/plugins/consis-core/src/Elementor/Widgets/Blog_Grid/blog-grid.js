/**
 * Paginador del blog sin recarga: pide la página por REST y reemplaza solo la
 * rejilla + paginador. Sin JS (o ante cualquier fallo) los enlaces normales
 * (?pag=N) siguen funcionando. Delegación en el documento, así también
 * funciona con widgets que el editor de Elementor vuelve a renderizar.
 */
const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const state = new WeakMap();

function pageFromUrl(url, varName) {
  const n = parseInt(new URL(url, location.href).searchParams.get(varName) || '1', 10);
  return Number.isFinite(n) && n > 0 ? n : 1;
}

async function load(root, pag, { push, url, focus = true }) {
  const results = root.querySelector('[data-blog-results]');
  const status = root.querySelector('[data-blog-status]');
  if (!results) return;

  const varName = root.dataset.var || 'pag';
  state.get(root)?.abort();
  const ctrl = new AbortController();
  state.set(root, ctrl);

  const api = new URL(root.dataset.rest, location.href);
  api.searchParams.set(varName, String(pag));
  api.searchParams.set('cfg', root.dataset.cfg);
  api.searchParams.set('sig', root.dataset.sig);

  results.classList.add('is-loading');
  results.setAttribute('aria-busy', 'true');

  try {
    const res = await fetch(api, { signal: ctrl.signal, headers: { Accept: 'application/json' } });
    if (!res.ok) throw new Error(String(res.status));
    const data = await res.json();
    if (typeof data.html !== 'string') throw new Error('respuesta');

    results.innerHTML = data.html;
    results.classList.remove('is-loading');
    results.removeAttribute('aria-busy');
    if (!reduced()) {
      results.classList.add('is-entering');
      setTimeout(() => results.classList.remove('is-entering'), 900);
    }

    // URL del paginador (la de la página que se muestra, sin parámetros ajenos).
    if (push) {
      const target = new URL(url, location.href);
      history.pushState({ consisBlog: true, pag: data.page }, '', target);
    }

    if (status) status.textContent = data.label || '';

    if (focus) {
      results.focus({ preventScroll: true });
      results.scrollIntoView({ behavior: reduced() ? 'auto' : 'smooth', block: 'start' });
    }
  } catch (err) {
    if (err.name === 'AbortError') return;
    // Respaldo: navegación normal.
    location.href = url || location.href;
  }
}

document.addEventListener('click', (event) => {
  if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
  const link = event.target.closest?.('.c-blog__pages a[data-pag]');
  const root = link?.closest('.c-blog[data-rest]');
  if (!link || !root) return;

  event.preventDefault();
  const pag = parseInt(link.dataset.pag, 10) || pageFromUrl(link.href, root.dataset.var || 'pag');
  load(root, pag, { push: true, url: link.href });
});

// Botón atrás/adelante: se vuelve a pedir la página que marca la URL.
window.addEventListener('popstate', () => {
  document.querySelectorAll('.c-blog[data-rest]').forEach((root) => {
    load(root, pageFromUrl(location.href, root.dataset.var || 'pag'), { push: false, url: location.href, focus: false });
  });
});
