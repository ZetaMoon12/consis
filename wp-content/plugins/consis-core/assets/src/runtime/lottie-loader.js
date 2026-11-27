/**
 * Cargador perezoso de medios animados (trait Has_Media):
 *
 * - [data-consis-lottie]: reproduce un .lottie/.json con @lottiefiles/dotlottie-web.
 *   La librería y su WASM (servido desde el propio plugin, sin CDN) se cargan
 *   solo cuando el elemento se acerca al viewport.
 * - video[data-consis-video]: asigna las fuentes (data-src) al acercarse y
 *   reproduce en loop; se pausa fuera de pantalla.
 *
 * Con prefers-reduced-motion se muestra el primer fotograma / el poster.
 */
import wasmUrl from '@lottiefiles/dotlottie-web/dotlottie-player.wasm?url';

const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
let libPromise = null;

function loadLib() {
  libPromise ??= import('@lottiefiles/dotlottie-web').then(({ DotLottie }) => {
    DotLottie.setWasmUrl(new URL(wasmUrl, import.meta.url).href);
    return DotLottie;
  });
  return libPromise;
}

function startLottie(el) {
  const canvas = el.querySelector('canvas');
  if (!canvas || el.dataset.lottieReady) return;
  el.dataset.lottieReady = '1';

  loadLib().then((DotLottie) => {
    const player = new DotLottie({
      canvas,
      src: el.dataset.consisLottie,
      loop: el.dataset.loop !== 'false',
      autoplay: !reduced,
      renderConfig: { autoResize: true, devicePixelRatio: Math.min(window.devicePixelRatio || 1, 2) },
    });
    player.addEventListener('load', () => el.classList.add('is-loaded'));
    el.consisPlayer = player;
  });
}

function startVideo(video) {
  if (!video.dataset.ready) {
    video.dataset.ready = '1';
    video.querySelectorAll('source[data-src]').forEach((s) => {
      s.src = s.dataset.src;
    });
    video.load();
  }
  if (!reduced) video.play().catch(() => {});
}

const observer = new IntersectionObserver(
  (entries) => {
    entries.forEach(({ target, isIntersecting }) => {
      if (target.matches('video')) {
        if (isIntersecting) startVideo(target);
        else if (!target.paused) target.pause();
        return;
      }
      if (isIntersecting) {
        startLottie(target);
        observer.unobserve(target);
      }
    });
  },
  { rootMargin: '200px 0px' },
);

export function init(root = document) {
  root.querySelectorAll?.('[data-consis-lottie], video[data-consis-video]').forEach((el) => observer.observe(el));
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
