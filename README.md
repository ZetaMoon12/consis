# Consis International – WordPress

Sitio local: http://consis.local/ (Laragon, raíz `C:\laragon\www\consis`).
Material de diseño (fuera del sitio): `C:\laragon\www\consis-design`.

Solo se versionan:

- `wp-content/themes/consis`: tema a medida (Vite + SCSS, autoload PSR-4 `Consis\Theme\`).
- `wp-content/plugins/consis-core`: widgets de Elementor, CPTs y ajustes (`Consis\Core\`).

## Requisitos

PHP 8.2+ (Laragon usa 8.3), Composer, Node 22+, WP-CLI, Elementor (gratis).

## Puesta en marcha tras clonar

```powershell
cd wp-content/themes/consis;   composer dump-autoload -o; npm install; npm run build
cd ../../plugins/consis-core;  composer dump-autoload -o; npm install; npm run build
wp consis seed-kit --user=<admin>   # Global Colors y Global Fonts en Elementor
wp elementor flush_css
```

Sin `vendor/` el tema y el plugin usan un autoloader PSR-4 interno, y sin
`dist/` la página carga sin estilos (queda un aviso en `debug.log`).

## Convenciones

- **Barril**: `inc/bootstrap.php` (tema) y `src/bootstrap.php` (plugin) son el único
  punto de entrada; las clases solo registran hooks.
- **Header y footer**: CPT *Layouts Consis* (`consis_layout`). Se crea un layout,
  se elige la ubicación (Header o Footer) en la caja lateral y se edita con
  Elementor. Si hay varios, gana el de menor *Orden*. Sin layout se imprime un
  header/footer HTML simple.
- **Tema de color por página**: Elementor → Ajustes de página → *Consis · Tema de
  color* (azul, verde, rojo, dorado, cian, naranja o personalizado). Define
  `--c-accent`, `--c-accent-2`, `--c-accent-deep` y `--c-glow`.
- **Fondos reutilizables** (Avanzado → Clases CSS de un contenedor):
  `bg-network`, `bg-dots`, `bg-dark-glow`, `bg-accent-deep`, `bg-surface`.
- **Fuente**: Outfit local (WOFF2, 400/600/700/800) en el grupo *Consis (local)*
  del selector de Elementor. Google Fonts está desactivado.
- **Widgets** (desde la Fase 3): `src/Elementor/Widgets/<Nombre>/` con
  `<Nombre>.php` (extiende `Base\Widget_Base`), `view.php`, `<slug>.scss` y
  `<slug>.js`. Vite compila cada uno por separado y Elementor solo los carga en
  las páginas que usan el widget.
