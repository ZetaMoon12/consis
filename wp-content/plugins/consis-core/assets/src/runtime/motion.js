/**
 * Runtime de animaciones Consis.
 *
 * Lee los data-attributes que emite el trait Has_Reveal_Animation:
 *   data-motion="fade|slide-up|blur"  data-motion-duration="800"
 *   data-motion-delay="0"  data-motion-children=".c-x__item"
 *   data-motion-stagger="90"  data-motion-mobile="off"
 *
 * - GSAP + ScrollTrigger se importan bajo demanda (chunk aparte) solo si hay
 *   algo que animar fuera del primer pantallazo.
 * - Lo visible al cargar no se anima (no retrasa el LCP ni parpadea).
 * - Respeta prefers-reduced-motion.
 * - En el editor de Elementor se reinicia cada vez que un widget se renderiza.
 */

const SELECTOR = '[data-motion]';
const FROM = {
  fade: { opacity: 0 },
  'slide-up': { opacity: 0, y: 40 },
  blur: { opacity: 0, filter: 'blur(14px)' },
};

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const isMobile = () => window.matchMedia('(max-width: 767px)').matches;
const isEditor = () => document.body.classList.contains('elementor-editor-active');

let gsapPromise = null;

function loadGsap() {
  gsapPromise ??= Promise.all([import('gsap'), import('gsap/ScrollTrigger')]).then(([core, st]) => {
    const gsap = core.gsap ?? core.default;
    const ScrollTrigger = st.ScrollTrigger ?? st.default;
    gsap.registerPlugin(ScrollTrigger);
    return { gsap, ScrollTrigger };
  });
  return gsapPromise;
}

function inViewport(el) {
  const r = el.getBoundingClientRect();
  return r.top < window.innerHeight && r.bottom > 0;
}

function collect(root) {
  const list = root.matches?.(SELECTOR) ? [root] : [];
  list.push(...root.querySelectorAll(SELECTOR));

  return list.filter((el) => {
    if (el.dataset.motionDone || !FROM[el.dataset.motion]) return false;
    if (isMobile() && el.dataset.motionMobile === 'off') return false;
    // Lo que ya está en pantalla al cargar se deja quieto (salvo en el editor).
    if (!isEditor() && inViewport(el)) {
      el.dataset.motionDone = 'skip';
      return false;
    }
    return true;
  });
}

function animate(gsap, el) {
  el.dataset.motionDone = '1';

  const ms = (v, d) => (Number.isFinite(Number(v)) ? Number(v) : d) / 1000;
  const children = el.dataset.motionChildren ? el.querySelectorAll(el.dataset.motionChildren) : [];
  const targets = children.length ? children : el;

  gsap.from(targets, {
    ...FROM[el.dataset.motion],
    duration: ms(el.dataset.motionDuration, 800),
    delay: ms(el.dataset.motionDelay, 0),
    stagger: children.length ? ms(el.dataset.motionStagger, 90) : 0,
    ease: 'power3.out',
    clearProps: 'opacity,transform,filter',
    scrollTrigger: isEditor() ? undefined : { trigger: el, start: 'top 88%', once: true },
  });
}

export function init(root = document) {
  if (reducedMotion.matches) return;

  const pending = collect(root instanceof Element || root instanceof Document ? root : document);
  if (!pending.length) return;

  loadGsap().then(({ gsap }) => pending.forEach((el) => animate(gsap, el)));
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

// Módulo diferido: el DOM ya está listo.
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => init());
else init();
