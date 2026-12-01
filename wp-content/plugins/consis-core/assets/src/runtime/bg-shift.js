/**
 * Cambio de fondo ligado al scroll (AE del Home): blanco -> oscuro -> blanco.
 *
 * Opt-in: clase `js-bg-shift` en contenedores de primer nivel consecutivos.
 * El que lleva `bg-dark-glow` (o `data-bg-shift="dark"`) es la sección oscura;
 * sus vecinos `js-bg-shift` (anterior y siguiente) son las claras.
 *
 * Cada sección clara recibe un velo (div.c-bgshift__veil, aria-hidden) con el
 * mismo fondo que bg-dark-glow, POR ENCIMA de su contenido y sin eventos. Solo
 * se anima su opacidad (scrub): el contenido queda "lavado" bajo el oscuro.
 *   - sección previa: velo 0 -> 1 mientras el borde superior de la oscura
 *     sube del 85% al 35% de la ventana.
 *   - sección siguiente: velo 1 -> 0 mientras el borde inferior de la oscura
 *     sube del 65% al 15%.
 * Con el velo casi opaco (> 0.9) el contenido de esa sección queda `inert`
 * (fuera de tab y de lectores; el velo no) y se libera al bajar de 0.9.
 * will-change solo mientras el velo cambia. Se recalcula también al cambiar de
 * tamaño las secciones (ResizeObserver).
 * Si la oscura fuese además `is-pin-stage` (sticky, su borde inferior no sube),
 * la salida usa el borde superior del hermano siguiente.
 * Sin GSAP ni layout por frame: una lectura de rect + escritura de opacity en
 * rAF. Reversible al subir. Sin prefers-reduced-motion ni en el editor de
 * Elementor no hace nada (fondos estáticos).
 */
const SEL = '.js-bg-shift';
const MAX = 0.94; // opacidad máxima del velo: deja un rastro del contenido
const INERT_AT = 0.9; // por encima de esta opacidad el contenido queda inerte
const clamp = (v) => Math.min(1, Math.max(0, v));

const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
let groups = [];
let raf = 0;
let ro = null;

const isDark = (el) => el.classList.contains('bg-dark-glow') || el.dataset.bgShift === 'dark';
const isShift = (el) => el && el.matches(SEL) && !isDark(el);

function veilFor(section) {
  let veil = section.querySelector(':scope > .c-bgshift__veil');
  if (!veil) {
    veil = document.createElement('div');
    veil.className = 'c-bgshift__veil';
    veil.setAttribute('aria-hidden', 'true');
    section.append(veil);
  }
  return veil;
}

const setInert = (side, on) => {
  if (side.inert === on) return;
  side.inert = on;
  [...side.section.children].forEach((el) => {
    if (!el.classList.contains('c-bgshift__veil')) el.inert = on;
  });
};

function teardown() {
  groups.forEach((g) => [g.prev, g.next].forEach((side) => side && setInert(side, false)));
  groups = [];
  ro?.disconnect();
  ro = null;
  document.querySelectorAll('.c-bgshift__veil').forEach((v) => v.remove());
}

function build() {
  teardown();
  if (reduced.matches || document.body.classList.contains('elementor-editor-active')) return;

  document.querySelectorAll(SEL).forEach((dark) => {
    if (!isDark(dark)) return;
    const prev = isShift(dark.previousElementSibling) ? dark.previousElementSibling : null;
    const next = isShift(dark.nextElementSibling) ? dark.nextElementSibling : null;
    if (!prev && !next) return;
    groups.push({
      dark,
      // Borde de salida: si la oscura es sticky su bottom no sube; se usa el top del siguiente.
      sibling: dark.classList.contains('is-pin-stage') ? dark.nextElementSibling : null,
      prev: prev && { section: prev, veil: veilFor(prev), v: -1, inert: false },
      next: next && { section: next, veil: veilFor(next), v: -1, inert: false },
    });
  });
  if (groups.length && 'ResizeObserver' in window) {
    ro = new ResizeObserver(schedule);
    groups.forEach((g) => [g.dark, g.prev?.section, g.next?.section].forEach((el) => el && ro.observe(el)));
  }
  update();
}

const set = (side, value) => {
  if (!side) return;
  const v = Math.round(value * MAX * 1000) / 1000;
  if (v === side.v) return;
  side.v = v;
  side.veil.style.opacity = String(v);
  side.veil.classList.toggle('is-shifting', value > 0 && value < 1);
  if (v > INERT_AT) setInert(side, true);
  else setInert(side, false);
};

function update() {
  raf = 0;
  const vh = window.innerHeight;
  groups.forEach((g) => {
    const r = g.dark.getBoundingClientRect();
    // Entrada: borde superior de la oscura del 85% al 35% de la ventana.
    set(g.prev, clamp((0.85 * vh - r.top) / (0.5 * vh)));
    const exit = g.sibling ? g.sibling.getBoundingClientRect().top : r.bottom;
    // Salida: borde inferior de la oscura del 65% al 15% de la ventana.
    set(g.next, clamp((exit - 0.15 * vh) / (0.5 * vh)));
  });
}

const schedule = () => {
  if (!raf && groups.length) raf = requestAnimationFrame(update);
};

function init() {
  build();
  window.addEventListener('scroll', schedule, { passive: true });
  window.addEventListener('resize', schedule, { passive: true });
  // El alto de las secciones cambia al cargar imágenes/fuentes y al revelar contenido.
  window.addEventListener('load', schedule);
  reduced.addEventListener?.('change', build);
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
else init();
