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
 *  - tope:   absoluta, con su borde inferior 24 px antes del primer elemento posterior
 *            `.consis-fc-stop` (clase CSS manual, p. ej. en un contenedor de primer nivel: ese
 *            contenedor y los siguientes ocupan todo el ancho, sin hueco), las preguntas
 *            frecuentes (`consis-faq`) o `.c-case-inline` ("Caso de éxito"); si no hay, antes del footer.
 *            Si ese elemento abre su sección (es el primer hijo visible de su padre, y así hacia
 *            arriba hasta el hijo directo del documento), el límite es el top de esa sección
 *            entera, para no invadir su padding superior (p. ej. sección oscura del FAQ).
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

  // Topes por prioridad: marca manual o preguntas frecuentes (ocupan todo el ancho, ver SCSS);
  // si no hay, "Caso de éxito"; si tampoco, el footer.
  const STOP_SELECTORS = ['.consis-fc-stop, .elementor-widget-consis-faq', '.c-case-inline'];

  // Primer elemento tope posterior al host. Se usa el propio widget (no su sección de primer
  // nivel): en varias internas comparte sección con Tabs/Hub/Caso de éxito.
  const findStop = () => {
    for (const selector of STOP_SELECTORS) {
      for (const el of page.querySelectorAll(selector)) {
        if (host.compareDocumentPosition(el) & Node.DOCUMENT_POSITION_FOLLOWING) return el;
      }
    }
    return null;
  };

  // Elemento que ocupa espacio (ignora <style>/<script>, display:none, etc.).
  const occupies = (el) => el.getClientRects().length > 0;

  // Sube mientras el elemento sea el primer hijo visible de su padre y este no sea el documento.
  const outermostOpener = (el) => {
    let current = el;
    while (current.parentElement && current.parentElement !== page && !current.parentElement.hasAttribute('data-elementor-type')) {
      const first = Array.from(current.parentElement.children).find(occupies);
      if (first !== current) break;
      current = current.parentElement;
    }
    return current;
  };

  // El DOM no cambia: se resuelve una sola vez (en el primer cálculo, con el layout ya pintado).
  let stopEl;
  const stopSection = () => {
    if (stopEl === undefined) {
      const found = findStop();
      stopEl = found ? outermostOpener(found) : null;
    }
    return stopEl;
  };

  const place = () => {
    frame = 0;
    if (!DESKTOP.matches) return;

    const gap = px('--fc-gap', 75);
    const rootRect = root.getBoundingClientRect();
    const stopEl = stopSection();
    // Límite inferior (coordenada de viewport): top del elemento tope o final del documento.
    const pageBottom = stopEl ? stopEl.getBoundingClientRect().top : page.getBoundingClientRect().bottom;
    // Fija: centrada en el área visible bajo el header; si no cabe, pegada arriba (header + 24).
    const header = headerH();
    const top = Math.max(header + 24, Math.round(header + (window.innerHeight - header - hostH) / 2));
    const scrollY = window.scrollY;

    host.style.setProperty('--fc-left', `${Math.round(rootRect.right + gap)}px`);

    let next;
    let abs;

    // En reposo la tarjeta va --fc-offset por debajo del inicio del widget (como en el diseño).
    const offset = Number.parseFloat(getComputedStyle(inner).getPropertyValue('--fc-offset')) || px('--fc-offset', 14);
    const restAbs = rootRect.top + offset + scrollY; // coordenada de documento en reposo
    // Coordenada de documento del tope; nunca por encima del reposo (contenido corto).
    const stopAbs = Math.max(pageBottom + scrollY - BOTTOM_GAP - hostH, restAbs);

    if (rootRect.top + offset >= top) {
      next = 'rest';
      abs = restAbs;
    } else if (pageBottom - BOTTOM_GAP - hostH < top) {
      next = 'stop';
      abs = stopAbs;
    } else {
      next = 'fixed';
    }

    host.classList.toggle('is-float-fixed', next === 'fixed');
    if (next === 'fixed') {
      host.style.top = `${top}px`;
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
