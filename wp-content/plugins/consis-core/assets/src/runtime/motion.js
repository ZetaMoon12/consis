/**
 * Runtime de animaciones Consis.
 *
 * Lee los data-attributes que emite el trait Has_Reveal_Animation:
 *   data-motion="fade|slide-up|blur"  data-motion-duration="800"
 *   data-motion-delay="0"  data-motion-children=".c-x__item"
 *   data-motion-stagger="90"  data-motion-mobile="off"
 *
 * - Lo visible al cargar no se anima (no retrasa el LCP ni parpadea).
 * - Lo que está más abajo se oculta y se anima al acercarse al viewport
 *   (IntersectionObserver). GSAP se importa bajo demanda (chunk aparte) la
 *   primera vez que algo entra en pantalla: no pesa en la carga inicial.
 * - Respeta prefers-reduced-motion y, si GSAP no carga, muestra todo.
 * - En el editor de Elementor se reinicia cada vez que un widget se renderiza.
 */

const SELECTOR = '[data-motion]';
// 'assemble': cada pieza llega desde una dirección distinta (puzzle, rejillas).
const ASSEMBLE = [[-60, -40, -6], [60, -40, 6], [-60, 40, 4], [60, 40, -4], [0, 70, 0]];
const FROM = {
  fade: { opacity: 0 },
  'slide-up': { opacity: 0, y: 40 },
  'slide-left': { opacity: 0, x: 60 },
  'slide-right': { opacity: 0, x: -60 },
  zoom: { opacity: 0, scale: 0.92 },
  blur: { opacity: 0, filter: 'blur(14px)' },
  assemble: {
    opacity: 0,
    x: (i) => ASSEMBLE[i % ASSEMBLE.length][0],
    y: (i) => ASSEMBLE[i % ASSEMBLE.length][1],
    rotation: (i) => ASSEMBLE[i % ASSEMBLE.length][2],
  },
};

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const isMobile = () => window.matchMedia('(max-width: 767px)').matches;
const isEditor = () => document.body.classList.contains('elementor-editor-active');

let gsapPromise = null;
const loadGsap = () => {
  gsapPromise ??= import('gsap').then((m) => m.gsap ?? m.default);
  return gsapPromise;
};

const ms = (v, d) => (Number.isFinite(Number(v)) ? Number(v) : d) / 1000;
const targetsOf = (el) => {
  const children = el.dataset.motionChildren ? [...el.querySelectorAll(el.dataset.motionChildren)] : [];
  return children.length ? children : [el];
};

// Puzzle (AE "MODULOS"): fade del conjunto (0.35 s) y la pieza principal entra
// desde la derecha en un solo movimiento rápido (0.8 s, sin pausa).
// Desplazamientos proporcionales al ancho del contenedor (822 px AE ~ 80 %).
function revealPuzzle(el, gsap) {
  const main = el.querySelector('.c-puzzle__piece--main');
  const w = (el.querySelector('.c-puzzle__grid') || el).offsetWidth;
  const total = w * 0.8;
  const clean = () => {
    gsap.set(el, { clearProps: 'opacity' });
    if (main) gsap.set(main, { clearProps: 'transform,transition' });
  };
  el.classList.remove('is-motion-pending');
  const tl = gsap.timeline({ delay: ms(el.dataset.motionDelay, 0), onComplete: clean, onInterrupt: clean });
  tl.fromTo(el, { opacity: 0 }, { opacity: 1, duration: 0.35, ease: 'power1.out' }, 0);
  if (!main) return;
  gsap.set(main, { x: total, transition: 'none' });
  // Petición del cliente (2026-12-03): sin pausa a mitad de camino; la pieza llega de un solo movimiento rápido
  // para que el usuario vea el puzzle armado casi al instante.
  tl.to(main, { x: 0, duration: 0.8, ease: 'power3.out' }, 0.05);
}

function reveal(el) {
  const targets = targetsOf(el);

  loadGsap()
    .then((gsap) => {
      if (el.classList.contains('c-puzzle') && el.dataset.motion === 'assemble') {
        revealPuzzle(el, gsap);
        return;
      }
      el.classList.remove('is-motion-pending');
      gsap.fromTo(
        targets,
        { ...FROM[el.dataset.motion] },
        {
          opacity: 1,
          x: 0,
          y: 0,
          scale: 1,
          rotation: 0,
          filter: 'blur(0px)',
          duration: ms(el.dataset.motionDuration, 800),
          delay: ms(el.dataset.motionDelay, 0),
          stagger: targets.length > 1 ? ms(el.dataset.motionStagger, 90) : 0,
          ease: 'power3.out',
          clearProps: 'opacity,transform,filter,scale,rotate,translate',
        },
      );
    })
    .catch(() => el.classList.remove('is-motion-pending'));
}

const observer = new IntersectionObserver(
  (entries) =>
    entries.forEach(({ target, isIntersecting }) => {
      if (!isIntersecting) return;
      observer.unobserve(target);
      reveal(target);
    }),
  { rootMargin: '0px 0px -12% 0px' },
);

function inViewport(el) {
  const r = el.getBoundingClientRect();
  return r.top < window.innerHeight && r.bottom > 0;
}

export function init(root = document) {
  if (reducedMotion.matches) return;

  const list = root.matches?.(SELECTOR) ? [root] : [];
  list.push(...(root.querySelectorAll?.(SELECTOR) ?? []));

  list.forEach((el) => {
    if (el.dataset.motionDone || !FROM[el.dataset.motion]) return;
    el.dataset.motionDone = '1';
    if (isMobile() && el.dataset.motionMobile === 'off') return;

    if (isEditor()) {
      reveal(el);
      return;
    }
    // Lo que ya se ve al cargar se deja quieto.
    if (inViewport(el)) return;

    el.classList.add('is-motion-pending');
    observer.observe(el);
  });

  // Seguridad: si algo queda pendiente demasiado tiempo (sin GSAP), se muestra.
  setTimeout(() => {
    if (gsapPromise) return;
    document.querySelectorAll('.is-motion-pending').forEach((el) => {
      if (inViewport(el)) el.classList.remove('is-motion-pending');
    });
  }, 4000);
}

// Editor de Elementor: re-init cada vez que se (re)renderiza un elemento.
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
