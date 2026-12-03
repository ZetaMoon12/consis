# Consis International – WordPress

Sitio local: http://consis.local/ (Laragon, raíz `C:\laragon\www\consis`).
Material de diseño (fuera del sitio): `C:\laragon\www\consis-design`.

Solo se versionan:

- `wp-content/themes/consis`: tema a medida (Vite + SCSS, autoload PSR-4 `Consis\Theme\`).
- `wp-content/plugins/consis-core`: widgets de Elementor, CPTs y ajustes (`Consis\Core\`).
- `wp-content/plugins/consis-core/content/`: snapshot del contenido de la BD (ver *Contenido y medios*).
- `wp-content/uploads/<año>/`: medios (sin `uploads/elementor/`, que se regenera).
- `.githooks/`: gancho `pre-commit` que exporta el contenido.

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

Tras clonar, activa el gancho una vez: `git config core.hooksPath .githooks`.

## Contenido y medios (local → producción)

La BD local es la fuente de verdad; el admin de producción no se edita.

- `wp consis content export` vuelca páginas, entradas, casos, eventos, reportes,
  layouts, plantillas y kit de Elementor, menús, adjuntos, términos, formularios
  de Fluent Forms (sin envíos) y las opciones del sitio que importan (portada,
  ajustes de Elementor, `theme_mods`) a `consis-core/content/snapshot.json.php`
  y `snapshot.hash`. Las URLs de `consis.local` quedan como marcadores. No
  incluye usuarios, comentarios ni envíos de formularios. El gancho
  `pre-commit` lo ejecuta y lo añade al commit (saltarlo: `git commit --no-verify`).
- En el servidor, `wp consis content import --yes` respalda el contenido actual
  completo en `../consis-sync-backups/` (junto a la raíz de WordPress, fuera de
  la web; si no puede, en `uploads/consis-sync-backups/`; se guardan 3), valida
  el snapshot (integridad, columnas, recuentos) y reemplaza esas tablas y
  opciones, pone la URL del servidor, vacía la caché de Elementor, la de objetos
  y WP Super Cache. Sin cambios en el hash no hace nada (`--force` para repetir).
- Si no se ejecuta el comando, el plugin importa solo al terminar una petición
  (con `fastcgi_finish_request`) o en wp-cron/admin (solo en entornos distintos de `local`; se desactiva con
  `define( 'CONSIS_SYNC_DISABLE', true );`). Un fallo queda en el log del
  servidor y no se reintenta con el mismo snapshot.
- Restaurar un respaldo: `wp consis content import --file=<respaldo> --yes`.
- `export` solo corre en local e `import` no corre en local (salvo `--force` /
  `--allow-local`). En nginx conviene bloquear
  `location ~* /(consis-sync-backups|consis-core/content)/ { deny all; }`.

**Despliegue**: cada push a `main` lanza `.github/workflows/deploy.yml`, que por
SSH ejecuta `~/bin/deploy-consis.sh` en el servidor (pull, respaldo de la BD,
`wp consis content import`, cachés, comprobación de la portada y vuelta atrás si
falla). Se puede relanzar a mano desde Actions (*Run workflow*).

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
  `bg-network--left` espeja la red a la izquierda y `bg-network--both` la pone
  a los dos lados (Contacto); `--both` se usa junto con `bg-network`, no con `--left`.
- **Fuente**: Outfit local (WOFF2, 400/600/700/800) en el grupo *Consis (local)*
  del selector de Elementor. Google Fonts está desactivado.
- **Widgets** (desde la Fase 3): `src/Elementor/Widgets/<Nombre>/` con
  `<Nombre>.php` (extiende `Base\Widget_Base`), `view.php`, `<slug>.scss` y
  `<slug>.js`. Vite compila cada uno por separado y Elementor solo los carga en
  las páginas que usan el widget.
- **Animaciones**: pestaña *Animación* de cada widget (fundido, deslizar,
  acercar, desenfoque, armar; cascada, retraso, desactivar en móvil). El medio
  del hero tiene *Animación de la imagen* (flotación, balanceo 3D, rotación,
  aros, giro 3D con frente y reverso), el tipo *Orbital* (con *Usar animación en
  video* opcional) y el tipo *Video* (WebM + MP4 con alfa apilado para Safari). Todo respeta
  `prefers-reduced-motion`. `motion.js` no anima lo visible al cargar (no afecta
  al LCP); la excepción es la entrada CSS del hero (`hero.scss`), que sube y
  aclara el texto al cargar; el título parte de 45 % de opacidad, nunca de 0
  (LCP).
  Lista de controles por sección para el editor: `consis-design\_docs\manual-edicion.md`, punto 11.

## Inventario

**Tema `consis`**: tokens/tipografía/fondos (`src/scss`), plantillas en
`templates/` (página, entrada, caso, evento, reporte, archivo, búsqueda, 404),
servicios en `inc/Core` (Assets, Fonts, Layout, Performance, Entries).

**Plugin `consis-core`** (`src/`):

| Área | Qué hace |
| --- | --- |
| `Content/Post_Types.php` | CPT `consis_case` (taxonomías País y Ramo), `consis_event`, `consis_report`. |
| `Content/Fields.php` | Grupos ACF por código (viajan con el plugin). ACF gratis no tiene Repeater: los resultados del caso son 6 grupos fijos. |
| `Content/Repository.php` | Lecturas normalizadas con transients, invalidados al guardar/borrar. |
| `Content/Case_View.php` | Marcado del caso (widget Listado de casos y plantilla single). |
| `Content/Seo.php` | Título/descripción/imagen/noindex por entrada, Open Graph, JSON-LD Organization + WebSite + BreadcrumbList (+ BlogPosting). |
| `PostTypes/Layout.php` | CPT `consis_layout` (header/footer editables con Elementor). |
| `Elementor/Widgets/*` | 40 widgets (Hero, FAQ, Tabs, Problema, Comparativa, Pasos, Cadena, Funcionalidades, Hub, Caso embebido, Listado de casos, Listado del blog, Tarjetas de recursos, Capas apiladas, Puzzle de módulos, Tarjeta destacada, Imagen con lista, Intro de contacto, Formulario, Globo, etc.). `Formulario` tiene variantes Tarjeta blanca, Tarjeta oscura, Sin tarjeta y Tarjeta con borde degradado (Contacto, `outline`). `Intro de contacto` (`consis-contact-intro`) muestra breadcrumb (automático, manual u oculto), etiqueta, imagen 586:235, título h1 y texto; sin animación por defecto y con la imagen en carga prioritaria (LCP). |
| `assets/src/runtime` | `motion.js` (entradas con GSAP bajo demanda), `counter.js`, `lottie-loader.js` (Lottie y video de heros, incluido el alfa apilado para Safari). |
| `assets/src/shared` | Módulos compartidos por varios widgets: `carousel.js` (Swiper con avance automático), `alpha-video.js` (video con alfa apilado, usado también por `icon-circles.js`), `path-motion.js` (trazo y bolas de Flow serpiente y de Steps 2×2/anillo/zigzag; estilos en `assets/src/scss/_path-motion.scss`). |
| `src/Support/Inline_Video.php` | Ilustración animada de video con alfa fuera de `Has_Media`: resultados de casos (`Case_View.php`) y tarjetas de Funcionalidades. |
| `src/Mail/*` | Menú **Leads y correo** (admin): destinatario de los leads (nombre, email, cargo, teléfono), copia (CC, con casilla) y copia oculta, y conexión con **Mailjet** (API Key, Secret Key, remitente validado) con botón de correo de prueba. `Mailjet.php` envía todo `wp_mail` por la API v3.1 (HTTPS) vía `pre_wp_mail` cuando está activo; `Lead_Routing.php` cambia `{wp.admin_email}` de los avisos de Fluent Forms por ese destinatario y añade CC/CCO. La opción `consis_mail_settings` **no viaja con el sync** (cada entorno la configura en su admin; las claves no llegan a git). Las claves admiten las constantes `CONSIS_MAILJET_API_KEY` / `CONSIS_MAILJET_SECRET_KEY`. |

**Página Contacto** (ID 69, `/contacto/`): una sola sección, con el widget
*Intro de contacto* a la izquierda y el *Formulario* (variante `outline`) con el
formulario *Agenda una consultoría*. No tiene hero, bloque de oficinas ni CTA.

**Plugins de terceros**: Elementor (gratis), ACF (gratis), Fluent Forms,
Safe SVG, WP Super Cache, FluentSMTP (sin configurar; el correo va por Mailjet desde *Leads y correo*).

**Favicon**: icono del sitio (`site_icon`, adjunto *Favicon Consis*, `uploads/2026/12/favicon-consis*.png`); viaja con el snapshot.

**Scripts de construcción de páginas** (fuera del repo):
`C:\laragon\www\consis-design\_build\pages` (`wp eval-file …`). Respaldos de base
de datos en `_build\db` y de `uploads` en `_build\uploads`.

## Rendimiento

- CSS y JS por widget: Elementor solo encola lo que usa cada página; el CSS de
  widget se incrusta en `<head>` (hasta 60 KB) y el de Elementor se imprime
  *interno* (Ajustes → Rendimiento → CSS Print Method = Internal).
- El JS del frontend de Elementor y jQuery **no se cargan** en el sitio público
  (`inc/Core/Performance.php`). Si se añade un widget nativo de Elementor que
  necesite JS (carrusel, lightbox, sticky…), se reactiva con
  `add_filter( 'consis_keep_elementor_frontend_js', '__return_true' );`.
  jQuery solo aparece donde otro script lo pide (Fluent Forms en Contacto).
- *Lazy load* de fondos de Elementor desactivado (los fondos son clases CSS).
- Caché de página: **WP Super Cache** en modo *Simple* (servido por PHP, sin
  tocar `.htaccess`), 1 h de vida, sin caché para usuarios con sesión ni para
  URLs con parámetros, y `/contacto/` excluida (nonce del formulario).
  En local la respuesta pasa de ~1,1 s a ~0,02 s. Al editar una página se limpia.
  **Tras cada `npm run build` o despliegue hay que vaciar la caché** (Ajustes →
  WP Super Cache → Borrar caché, o borrar `wp-content/cache/supercache`): los
  nombres de los CSS/JS llevan hash y las páginas cacheadas apuntarían a los viejos.
- Fuentes locales con `preload`, imágenes WebP con `srcset`, LCP con
  `fetchpriority="high"` (opción *Carga prioritaria* del medio).

## Animaciones desde After Effects

Los heros con video salen del proyecto de After Effects del diseñador
(`C:\laragon\www\consis-design\Pagina Web\animaciones carpeta\animaciones carpeta\animaciones.aep`, AE 2027).
El `.aep` original no se modifica: el trabajo va sobre la copia
`_build\ae\animaciones-claude.aep`. Todo está en `C:\laragon\www\consis-design\_build\ae\`
(fuera de este repo).

| Paso | Comando | Qué hace |
| --- | --- | --- |
| 1 | `AfterFX.exe -r dump-comps.jsx` | Vuelca las composiciones a `comps.json` (solo lectura). |
| 2 | `AfterFX.exe -r prep-copy.jsx` | Crea la copia de trabajo con nombres de composición únicos. |
| 3 | `AfterFX.exe -r make-web-comps.jsx` | Crea las comps `WEB <nombre>` (capa del hero con sus efectos). |
| 4 | `bash render-heroes.sh` | aerender con la plantilla "Calidad alta con Alfa" según `heroes.txt` (`salida\|comp\|frame_ini\|frame_fin`) → `renders\*.mov` (ProRes 4444). |
| 5 | `bash encode.sh renders/X.mov web [lado_max=720] [crf_vp9=34]` | Recorta por el alfa y genera `web\X.webm`, `web\X-alpha.mp4` (alfa apilado) y `web\X-poster.webp`. `X264CRF` (por defecto 22) ajusta el MP4. |
| 6 | `wp eval-file assign-heroes.php` | Importa a Medios con prefijo `ae-` y asigna al hero de cada página. Idempotente. Guarda copia de `_elementor_data` en `_build\ae\backup\`. `CONSIS_AE_ONLY=slug1,slug2` limita las páginas. |

- `AfterFX.exe` está en `C:\Program Files\Adobe\Adobe After Effects 2027\Support Files\`
  (usa la ruta completa si no está en el PATH).
- Pasos 1–3: en After Effects, Preferencias → permitir que los scripts escriban
  archivos y accedan a la red.
- Bodymovin 5.12.2 está instalado, pero los heros no se exportan a Lottie: CC Sphere,
  luces 3D, Light Sweep y Glow no son compatibles.
- Tras subir los archivos, vaciar la caché (ver Rendimiento). Además de WP Super
  Cache, hay que vaciar la caché de Elementor con
  `\Elementor\Plugin::$instance->files_manager->clear_cache()` (los scripts de
  asignación la llaman al final; a mano, desde Elementor: Herramientas → Regenerar
  CSS y datos).

### Asignación a las páginas (tandas)

Cada tanda es un script `wp eval-file` en `_build\ae\` que importa los renders de
`_build\ae\web\` a Medios (prefijo `ae-`, idempotente: reutiliza los adjuntos por
título), configura los widgets de cada página y guarda antes una copia de
`_elementor_data` en `_build\ae\backup\` (`<slug>-tandaN-<fecha>.json`; los casos
usan `casos-<slug>-tandaN-<fecha>.json`). Todas aceptan `CONSIS_AE_ONLY=slug1,slug2`.

| Script | Qué asigna |
| --- | --- |
| `assign-tanda2.php` | Monedas en video de *Círculos con icono* (Riesgos Generales y Soporte); bolas en *Flow* de Reinsurance y Protección; ilustración 3D en *Lista con ilustración* (Beneficios de Soporte, Consultoría y Gerencia). |
| `assign-tanda3.php` | Globo en video en Inicio y Nosotros (`globo.webm`); recorrido de pestañas en Inicio (`autoplay_interval` 2800 ms). |
| `assign-tanda4.php` | Ilustraciones de resultados de los casos (CPT `consis_case`: `result_N_video_*`, o `result_N_icon` + `result_N_motion = pulse` en Seguros Azteca); bolas en *Pasos* de Servicios, Gerencia y Consultoría; ilustraciones de tarjetas de *Funcionalidades* en Factory y Mobile; flechas en un *Texto con ilustración* de Factory; carrusel ACSEL de Inicio con avance automático (900/1200 ms). |
| `assign-tanda5a.php` | *Flow* en `layout = snake` (Reinsurance, con reordenado de nodos; Protección); disposición de *Pasos* (2×2 en Servicios, anillo en Gerencia, zigzag en Consultoría); variante `card` en las listas de Beneficios. Vida solo con `CONSIS_FLOW_VIDA=1`. |
| `assign-tanda5b.php` | Bloque *Pasos* nuevo en Factory (pasos 3 y 4 provisionales; título interno marcado); tira *Funcionalidades* en Riesgos Generales (6 tarjetas, avance automático 830/1170 ms); mosaicos resaltados de *Resource cards* en Recursos (`tiles_cycle`, 1767 ms). |

Los ajustes sin control propio (por ejemplo, la animación de los puntos de la
cadena de valor) vienen en el código del widget y no requieren script.

## SEO

- Cada página/entrada/caso tiene la caja **SEO** (título, meta descripción,
  imagen para redes, noindex). También en Elementor → Ajustes de página → SEO.
  Vacío = título "Página | Consis International" y descripción del extracto.
- JSON-LD: Organization + WebSite (todas), BreadcrumbList (internas),
  BlogPosting (artículos), FAQPage (widget FAQ con la opción activa).
- Sitemap nativo: `/wp-sitemap.xml` (sin usuarios ni tipos internos; las
  entradas con noindex salen). `robots.txt` nativo con el sitemap.
- Imagen por defecto para redes: opción `consis_seo_default_image` (ID).
- Se eligió una implementación propia en vez de Rank Math/Yoast: el sitio
  necesita unas pocas metas y schema; un plugin SEO completo añade decenas de
  consultas, CSS/JS de administración y opciones que nadie mantendrá.

## Pasar a producción

1. **Código**: subir `wp-content/themes/consis` y `wp-content/plugins/consis-core`
   con `dist/` compilado (`npm run build` en ambos) y `composer dump-autoload -o`.
2. **Plugins**: instalar las mismas versiones de Elementor, ACF, Fluent Forms,
   Safe SVG, WP Super Cache y FluentSMTP.
3. **Base de datos**: `wp db export consis.sql` en local → importar en el servidor
   → `wp search-replace 'http://consis.local' 'https://www.dominio.com' --all-tables --precise`
   → `wp elementor replace_urls http://consis.local https://www.dominio.com`
   → `wp elementor flush_css` → `wp rewrite flush`.
4. **Uploads**: copiar `wp-content/uploads` completo (no está en git ni en el SQL).
5. **wp-config.php**: `WP_ENVIRONMENT_TYPE = 'production'` (apaga WP_DEBUG y el
   log), claves y sales nuevas (https://api.wordpress.org/secret-key/1.1/salt/),
   credenciales de BD del servidor, `DISALLOW_FILE_EDIT` ya está en true.
   Revisar que `WP_CACHE` y `WPCACHEHOME` apunten a la ruta del servidor.
6. **HTTPS**: certificado (Let's Encrypt), redirección 301 de http→https y de
   la variante sin/con www; `Ajustes → Generales` con https.
7. **Caché**: en WP Super Cache cambiar a modo *Expert* (mod_rewrite) si el
   servidor es Apache, o usar la caché del hosting (LiteSpeed Cache solo si el
   servidor es LiteSpeed; en Nginx, FastCGI cache). Mantener excluida
   `/contacto/`. Si hay CDN, cachear `wp-content/uploads` y `dist/` 1 año
   (los archivos de `dist/` llevan hash).
8. **Correo**: en el admin de producción, menú **Leads y correo** (excepción a
   "el admin de producción no se edita": estos ajustes no viajan con el sync):
   destinatario y copias de los leads, API Key y Secret Key de Mailjet y
   remitente validado en Mailjet (dominio con SPF, DKIM y DMARC). Activar
   *Enviar los correos del sitio con Mailjet*, pulsar *Enviar correo de prueba*
   y después enviar el formulario de Contacto. FluentSMTP queda sin uso mientras
   Mailjet esté activo.
9. **Compresión**: activar Brotli o gzip en el servidor para HTML, CSS, JS, SVG
   y JSON; `Cache-Control` largo para estáticos con hash.
10. **Buscadores**: `Ajustes → Lectura → Visibilidad` desmarcado, enviar
    `/wp-sitemap.xml` a Search Console, revisar `robots.txt`.
11. **Legales y contenido pendiente**: ver la lista de pendientes del cliente
    en `consis-design\_docs\manual-edicion.md`.
