/**
 * Tarjeta flotante de solución (Ajustes de página → Tarjeta flotante de solución).
 *
 * El host `.c-float-host` se renderiza dentro del widget Problema. Aquí se mueve
 * justo después de la sección que contiene el widget (hijo directo del documento
 * de Elementor): así queda fuera de los contextos de apilamiento de las
 * secciones (isolation: isolate) y puede pasar por encima de todas las
 * posteriores, y en el orden de lectura sigue a la sección "Problema".
 *
 * Estados (sin saltos: cada transición ocurre cuando las dos posiciones coinciden):
 *  - reposo: absoluta en su sitio, al nivel del widget (se mueve con la página);
 *  - fija:   position fixed a la altura de --fc-top (bajo el header fijo);
 *  - tope:   absoluta, con su borde inferior 24 px antes del final del contenido
 *            (el footer empieza ahí).
 * Solo escritorio (> 1024 px) y fuera del editor. Sin JS la tarjeta queda
 * absoluta en reposo; con "reducir movimiento" el comportamiento es el mismo
 * (no hay animación, solo posición).
 */
const DESKTOP = window.matchMedia('(min-width: 1025px)');
const BOTTOM_GAP = 24;

const setup = (host) => {
  if (host.hasAttribute('data-float-ready')) return;
  if (document.body.classList.contains('elementor-editor-active')) return;

  const root = host.closest('.c-problem--float');
  const page = root?.closest('[data-elementor-type]');
  if (!root || !page) return;

  host.setAttribute('data-float-ready', '');

  // Mover tras la sección (hijo directo del documento) que contiene el widget.
  let section = root;
  while (section.parentElement && section.parentElement !== page) section = section.parentElement;
  if (section.parentElement === page) page.insertBefore(host, section.nextSibling);

  const inner = host.querySelector('.c-problem') || host;
  host.classList.add('is-float-ready');

  let hostH = host.offsetHeight;
  let frame = 0;
  let state = '';

  const px = (name, fallback) => {
    const value = parseFloat(getComputedStyle(document.body).getPropertyValue(name));
    return Number.isFinite(value) ? value : fallback;
  };

  const headerH = () => {
    const value = parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--consis-header-h'));
    return Number.isFinite(value) ? value : 76;
  };

  const place = () => {
    frame = 0;
    if (!DESKTOP.matches) return;

    const gap = px('--fc-gap', 75);
    const rootRect = root.getBoundingClientRect();
    const pageBottom = page.getBoundingClientRect().bottom;
    const top = headerH() + 24;
    const scrollY = window.scrollY;

    host.style.setProperty('--fc-left', `${Math.round(rootRect.right + gap)}px`);

    const stopAbs = pageBottom + scrollY - BOTTOM_GAP - hostH; // coordenada de documento del tope
    let next;
    let abs;

    // En reposo la tarjeta va --fc-offset por debajo del inicio del widget (como en el diseño).
    const offset = Number.parseFloat(getComputedStyle(inner).getPropertyValue('--fc-offset')) || px('--fc-offset', 14);

    if (rootRect.top + offset >= top) {
      next = 'rest';
      abs = rootRect.top + offset + scrollY;
    } else if (pageBottom - BOTTOM_GAP - hostH < top) {
      next = 'stop';
      abs = stopAbs;
    } else {
      next = 'fixed';
    }

    host.classList.toggle('is-float-fixed', next === 'fixed');
    if (next === 'fixed') {
      host.style.top = '';
    } else {
      host.style.top = `${Math.round(abs)}px`;
    }
    state = next;
    host.dataset.floatState = state;
  };

  const request = () => {
    if (!frame) frame = window.requestAnimationFrame(place);
  };

  const measure = () => {
    hostH = host.offsetHeight;
    request();
  };

  window.addEventListener('scroll', request, { passive: true });
  window.addEventListener('resize', measure, { passive: true });
  DESKTOP.addEventListener?.('change', measure);

  if ('ResizeObserver' in window) {
    const ro = new ResizeObserver(measure);
    ro.observe(host);
    ro.observe(page);
  }

  window.addEventListener('load', measure, { once: true });
  measure();
};

const init = (scope = document) => scope.querySelectorAll?.('[data-float-card]').forEach(setup);

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => init());
else init();
