/**
 * JS base del tema (módulo ES, diferido, sin dependencias).
 * Marca el header como "scrolled" para los estilos sticky.
 */
const header = document.querySelector('.site-header');

if (header) {
  const onScroll = () => header.classList.toggle('is-scrolled', window.scrollY > 8);
  onScroll();
  window.addEventListener('scroll', onScroll, { passive: true });
}
