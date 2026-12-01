/**
 * Botón de pausa/reanudación para animaciones automáticas de más de 5 s
 * (WCAG 2.2.2). Mismo markup y estilo que el de Logos (clase .c-pause en
 * common.scss). Solo se crea cuando el autoplay está activo.
 *
 * @param {object}      o
 * @param {HTMLElement} o.target     Elemento junto al que se inserta.
 * @param {'append'|'after'} [o.place='after'] 'append' lo mete dentro de target; 'after' tras él.
 * @param {(paused:boolean)=>void} o.onChange Se llama al pulsar (no al llamar a set()).
 */
export const PAUSE_LABEL = 'Pausar animación';
export const PLAY_LABEL = 'Reanudar animación';

const ICONS = '<svg class="c-pause__ico-pause" width="12" height="14" viewBox="0 0 12 14" aria-hidden="true" focusable="false"><path d="M1 0h3.5v14H1zM7.5 0H11v14H7.5z" fill="currentColor"/></svg>'
  + '<svg class="c-pause__ico-play" width="12" height="14" viewBox="0 0 12 14" aria-hidden="true" focusable="false"><path d="M1 0l10 7-10 7z" fill="currentColor"/></svg>';

/** Devuelve { button, set(paused), isPaused(), destroy() }. */
export function addPauseToggle({ target, place = 'after', onChange }) {
  const button = document.createElement('button');
  button.type = 'button';
  button.className = 'c-pause';
  button.setAttribute('aria-pressed', 'false');
  button.setAttribute('aria-label', PAUSE_LABEL);
  button.innerHTML = ICONS;

  let paused = false;
  const set = (value) => {
    paused = !!value;
    button.classList.toggle('is-paused', paused);
    button.setAttribute('aria-pressed', String(paused));
    button.setAttribute('aria-label', paused ? PLAY_LABEL : PAUSE_LABEL);
  };
  button.addEventListener('click', () => {
    set(!paused);
    onChange(paused);
  });

  if (place === 'append') target.appendChild(button);
  else target.after(button);

  return {
    button,
    set,
    isPaused: () => paused,
    destroy: () => button.remove(),
  };
}
