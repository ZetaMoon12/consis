/**
 * Header / Mega Menú Consis.
 * - Megamenús: abre con clic o con el puntero (hover con retardo), Esc cierra
 *   y devuelve el foco, clic fuera o foco fuera cierra.
 * - Panel mobile: hamburguesa, foco atrapado, Esc cierra, acordeones.
 * - Sticky: clase is-scrolled al bajar.
 */
const HOVER = window.matchMedia('(hover: hover) and (pointer: fine)');

function setupHeader(root) {
  if (root.dataset.ready) return;
  root.dataset.ready = '1';

  const wrapper = root.closest('.site-header') ?? root;
  const toggle = root.querySelector('.c-header__toggle');
  const drawer = root.querySelector('.c-header__drawer');
  const megaButtons = [...root.querySelectorAll('.c-header__item.has-mega > .c-header__link')];

  // Altura real para el modo transparente y la posición del panel mobile.
  const syncHeight = () => {
    const h = root.querySelector('.c-header__bar').offsetHeight;
    document.documentElement.style.setProperty('--consis-header-h', `${h}px`);
    const top = root.querySelector('.c-header__bar').getBoundingClientRect().bottom;
    root.style.setProperty('--consis-drawer-top', `${Math.max(0, top)}px`);
  };

  // ------------------------------------------------------------ Scroll
  const onScroll = () => {
    const scrolled = window.scrollY > 8;
    root.classList.toggle('is-scrolled', scrolled);
    wrapper.classList.toggle('is-scrolled', scrolled);
  };
  onScroll();
  syncHeight();
  window.addEventListener('scroll', onScroll, { passive: true });
  window.addEventListener('resize', syncHeight, { passive: true });

  // ------------------------------------------------------------ Megamenús
  const panelOf = (btn) => document.getElementById(btn.getAttribute('aria-controls'));

  const close = (btn, focus = false) => {
    if (btn.getAttribute('aria-expanded') !== 'true') return;
    btn.setAttribute('aria-expanded', 'false');
    const panel = panelOf(btn);
    panel.classList.remove('is-open');
    setTimeout(() => {
      if (btn.getAttribute('aria-expanded') === 'false') panel.hidden = true;
    }, 220);
    if (focus) {
      btn.dataset.noFocusOpen = '1';
      btn.focus();
      delete btn.dataset.noFocusOpen;
    }
  };

  const open = (btn) => {
    megaButtons.forEach((other) => other !== btn && close(other));
    const panel = panelOf(btn);
    panel.hidden = false;
    requestAnimationFrame(() => panel.classList.add('is-open'));
    btn.setAttribute('aria-expanded', 'true');
  };

  megaButtons.forEach((btn) => {
    const item = btn.parentElement;
    let timer;

    const isLink = btn.tagName === 'A';

    btn.addEventListener('click', (e) => {
      const expanded = btn.getAttribute('aria-expanded') === 'true';
      if (isLink) {
        // Enlace con panel: con puntero fino el clic navega; en táctil el
        // primer toque abre el panel y el segundo navega.
        if (HOVER.matches || expanded) return;
        e.preventDefault();
        open(btn);
        return;
      }
      expanded ? close(btn) : open(btn);
    });

    // Foco de teclado sobre un enlace con panel: lo abre.
    if (isLink) {
      btn.addEventListener('focus', () => {
        if (!btn.dataset.noFocusOpen && btn.matches(':focus-visible')) {
          clearTimeout(timer);
          open(btn);
        }
      });
    }

    btn.addEventListener('keydown', (e) => {
      if (e.key !== 'ArrowDown') return;
      e.preventDefault();
      open(btn);
      panelOf(btn).querySelector('a[href]')?.focus();
    });

    item.addEventListener('mouseenter', () => {
      if (!HOVER.matches) return;
      clearTimeout(timer);
      timer = setTimeout(() => open(btn), 80);
    });
    item.addEventListener('mouseleave', () => {
      if (!HOVER.matches) return;
      clearTimeout(timer);
      timer = setTimeout(() => close(btn), 180);
    });
    item.addEventListener('focusout', (e) => {
      if (!item.contains(e.relatedTarget)) close(btn);
    });
    item.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') close(btn, true);
    });
  });

  document.addEventListener('click', (e) => {
    if (!root.contains(e.target)) megaButtons.forEach((btn) => close(btn));
  });

  // ------------------------------------------------------------ Panel mobile
  if (!toggle || !drawer) return;

  const focusables = () =>
    [toggle, ...drawer.querySelectorAll('a[href], button:not([disabled])')].filter((el) => el.offsetParent !== null || el === toggle);

  const setDrawer = (state) => {
    toggle.setAttribute('aria-expanded', String(state));
    toggle.setAttribute('aria-label', state ? toggle.dataset.labelClose : toggle.dataset.labelOpen);
    root.classList.toggle('is-drawer-open', state);
    document.body.classList.toggle('consis-drawer-open', state);

    if (state) {
      syncHeight();
      drawer.hidden = false;
      requestAnimationFrame(() => drawer.classList.add('is-open'));
    } else {
      drawer.classList.remove('is-open');
      setTimeout(() => {
        if (toggle.getAttribute('aria-expanded') === 'false') drawer.hidden = true;
      }, 240);
    }
  };

  toggle.addEventListener('click', () => setDrawer(toggle.getAttribute('aria-expanded') !== 'true'));

  root.addEventListener('keydown', (e) => {
    if (toggle.getAttribute('aria-expanded') !== 'true') return;

    if (e.key === 'Escape') {
      setDrawer(false);
      toggle.focus();
      return;
    }

    if (e.key === 'Tab') {
      const list = focusables();
      const first = list[0];
      const last = list[list.length - 1];
      if (e.shiftKey && document.activeElement === first) {
        e.preventDefault();
        last.focus();
      } else if (!e.shiftKey && document.activeElement === last) {
        e.preventDefault();
        first.focus();
      }
    }
  });

  drawer.querySelectorAll('.c-header__acc-toggle').forEach((btn) => {
    btn.addEventListener('click', () => {
      const openState = btn.getAttribute('aria-expanded') !== 'true';
      btn.setAttribute('aria-expanded', String(openState));
      btn.closest('.c-header__acc').classList.toggle('is-open', openState);
    });
  });

  // Al pasar a escritorio se cierra el panel.
  window.matchMedia('(min-width: 1025px)').addEventListener('change', (e) => e.matches && setDrawer(false));
}

const init = (scope = document) => scope.querySelectorAll('[data-consis-header]').forEach(setupHeader);

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => init());
else init();

window.addEventListener('elementor/frontend/init', () => {
  window.elementorFrontend?.hooks?.addAction('frontend/element_ready/consis-header.default', ($el) => init($el[0]));
});
