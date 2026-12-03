# Contexto de decisiones – Consis

Contexto acumulado para Opus y los subagentes. Recoge decisiones del cliente que **no están en el diseño original** y que no hay que revertir al "alinear con el diseño". Léelo antes de tocar las páginas que se mencionan.

## Internas de Soluciones (2026-12-03)

### Páginas afectadas

| ID | URL | Widget que cambia de una página a otra (posición 5) |
| --- | --- | --- |
| 58 | `/soluciones/cumplimiento-fianzas-cauciones/` | `consis-cycle-steps` (diseño `ring`) |
| 57 | `/soluciones/proteccion-de-credito/` | `consis-flow` |
| 54 | `/soluciones/riesgos-generales/` | `consis-icon-circles` |
| 55 | `/soluciones/salud/` | `consis-steps-h` |
| 56 | `/soluciones/vida/` | `consis-routes` |

Todas usan la misma plantilla, con 4 contenedores de primer nivel:

| Índice | Contenedor | Contenido |
| --- | --- | --- |
| 0 | Hero | `consis-hero` |
| 1 | Problema | `consis-problem` |
| 2 | Bloque claro | icon-list, compare, el widget variable de la tabla y icon-list «Beneficios» |
| 3 | Bloque oscuro | features (Funcionalidades), tabs, text-block «Integraciones», text-block «Caso de éxito», faq |

Vida no tiene tabs; en su lugar lleva dos text-block: «Arquitectura y tecnología» y «Hoja de ruta de IA».

### Cómo se limitan los cambios a estas páginas

- La clase `consis-solution-inner` del `<body>` sale de `src/Elementor/PageSettings/FloatCard.php`. Se añade cuando la página tiene activa la tarjeta flotante **y** su padre tiene el slug `soluciones`.
- Úsala siempre para cambios que solo valgan aquí. Los widgets de estas páginas también se usan en el home, en Acsel (IDs 47-51) y en otras páginas; por eso **no se cambia el CSS por defecto de los widgets**.
- Todas las reglas `consis-solution-inner` están al final de `wp-content/plugins/consis-core/src/Elementor/Widgets/Problem/problem.scss`. Ese widget se carga en las 5 páginas, así que su CSS siempre está presente.
- Hay una excepción: la alineación a la izquierda de los bloques de Vida está en `Widgets/Routes/routes.scss`.

### Decisiones en móvil (≤767 px, `@include mobile`)

1. **Hero:** primero el botón «Hablar con un consultor» y debajo la ilustración grande.
   - Es el ajuste `mobile_btn_first=yes` del widget Hero, activado en las 5 páginas.
   - Migas de pan, etiqueta de la línea, título y párrafo van centrados. Se consigue con `--hero-align: center` y `.c-hero__top { align-items: center }`.
2. **Textos de sección centrados:** todos los títulos y párrafos sueltos van centrados: Problema, Propuesta de valor, títulos de icon-list, títulos pequeños de cycle/flow/steps-h/routes/icon-circles, Funcionalidades, Arquitectura, Integraciones, Caso de éxito y Preguntas frecuentes.
   - El selector usa `body.consis-solution-inner .elementor .elementor-element.elementor-element …`, con especificidad 0,5,1, para ganar a los controles de alineación de Elementor.
   - En Funcionalidades las flechas del carrusel van centradas debajo del título.
3. **Interiores sin centrar:** se dejan a la izquierda las filas de icon-list (ícono + texto), las tarjetas compare («Tu operación hoy / Con Acsel»), las tarjetas del carrusel, las preguntas y respuestas del FAQ, los pasos de steps-h y routes (excepción 2026-12-03: el flujo «serpiente» de `consis-flow` va centrado, conservando la barra lateral, a petición del cliente; regla al final de `problem.scss`), y la tarjeta lateral de Problema. Centrarlos se ve desordenado.
4. **Sin márgenes negativos:** el margen inferior móvil (`_margin_mobile.bottom`) de `compare`, `routes`, `flow` y `features` está en 0.
   - Con valores negativos (hasta -120 px), la sección siguiente subía y tapaba el texto bajo «Con Acsel», solapaba los bloques naranja y verde de Vida y cortaba la tarjeta de Funcionalidades.
   - Para ganar espacio en móvil no se usan márgenes negativos.
5. **Pasos de Salud (`consis-steps-h`):** el paso 1 abre por defecto (`active=first`) y hay 14 px de separación entre pasos (`.c-steps-h { gap: 14px }`).

### Decisiones en escritorio (relacionadas)

- **Tarjeta flotante «Sectores y usuarios»:** baja con el scroll solo hasta el final de Beneficios y no se monta sobre el carrusel.
  - Se consigue con la clase `consis-fc-stop` en el contenedor 3 (Funcionalidades). La lógica está en `Problem/problem.js` (`STOP_SELECTORS`) y `problem.scss`.
  - Desde ese contenedor hacia abajo el contenido ocupa todo el ancho.
- **Carrusel de Funcionalidades:** conserva 820 px de ancho (valor del control `max_width`) y `per_view=2.05`, como en el diseño, aunque esté en la zona a todo ancho. Hay una regla en `problem.scss` que lo garantiza.
- **Alineación:**
  - **Por encima de Funcionalidades:** todo el texto va a la izquierda. Incluye el título y la entradilla de Problema, los títulos de icon-list, el título del ciclo y los textos de los bloques de Vida.
  - **Desde Funcionalidades hacia abajo:** vale lo del diseño. «Integraciones» va centrado (título y texto) y en «Caso de éxito» el título va centrado y el párrafo a la izquierda.
  - **Excepción a revisar:** los textos alrededor del anillo de Cumplimiento siguen centrados porque forman parte del dibujo. Si el cliente los quiere a la izquierda, hay que rediseñar la composición.

### Cómo se trabaja con estas páginas

- **Contenido de Elementor:** los ajustes de márgenes, alineaciones y paso activo se guardan en `_elementor_data` (BD local, que es la fuente de verdad).
  - Cámbialos con WP-CLI y un script PHP (`wp eval-file`) que recorra el árbol por `widgetType` o por id.
  - Antes, guarda una copia: `wp post meta get <ID> _elementor_data`. Ojo: la advertencia de Imagick sale por stdout y hay que quitarla del archivo.
- **Después de cualquier cambio:**
  - Ejecuta `npm run build` en `consis-core`.
  - Vacía las cachés con `wp eval "wp_cache_clear_cache(); \Elementor\Plugin::\$instance->files_manager->clear_cache();"`.
  - Comprueba con capturas a 390 px y 1440/1920 px (playwright-core + Chrome del sistema). Añade `?nc=<timestamp>` a las URLs para saltar la caché.
- **Sitio público:** consist.ingenews.com.co puede ir atrasado respecto a local. Por eso Lina vio ahí los tags del Caso de éxito (widget `case-inline` viejo) y el botón del hero en otro orden. Se corrige al desplegar el contenido; no se toca el admin de producción.

## Internas de Plataforma (2026-12-03)

- Páginas 47 Suite, 48 Claims, 49 Reinsurance, 50 Factory, 51 Mobile (padre `plataforma`). Alineadas con los renders del diseñador salvo Suite (sin render).
- Body class `consis-platform-inner` (FloatCard.php, padre `plataforma` + tarjeta flotante). Comparte el bloque móvil de Soluciones en `problem.scss` vía `body:is(.consis-solution-inner, .consis-platform-inner)`. NO comparte la alineación izquierda de escritorio ni el carrusel de 820 px (en Plataforma Funcionalidades es grid 2 col).
- Reglas propias al final de `problem.scss`: último ítem impar de features a 2 columnas (texto izq + ilustración der), iconos de icon-list light en navy, título de flow como etiqueta pequeña, tamaños del hub.
- Tabs tiene 3 controles nuevos (por defecto off): `mobile_accordion` (49, 51), `tabs_align=space-between` (49, 51) e `image_side` (48; con una sola pestaña no actives el acordeón).
- Caso de éxito en modo manual, sin tags, cliente ni enlace (49, 50, 51). Hub con logo `acsel-*-navy.svg` en el centro.
- Assets: iconos de icon-list, nodos del hub, ilustraciones y fotos extraídos de los .ai originales (D:\downloads\PLATAFORMA-…\<ACSEL X>_Carpeta\*.ai, PDF compatibles: pág. 0 escritorio, 1 móvil). Iconos vectoriales con el script ai_icon.py (trazos de get_drawings → SVG); variante dark en blanco, light en navy; icon_size 48.
- Acsel Suite (47) usa el diseño de «ACSEL SUITE.ai», igual que /plataforma/ (46): hero, capas apiladas, spotlight, puzzle y CTA, sin tarjeta flotante. Clase de body `consis-platform-suite` (46 y 47) para el hero grande (hero.scss) y la pila de 340 px.
- Hub: con 3 nodos, triángulo con el vértice arriba; con 2 nodos + logo central → `c-hub--trio` (3 círculos iguales, Claims). Las líneas finas solo se ven en Plataforma.
- Respuesta del FAQ de Claims «¿Puedo probar una regla…?» redactada (no viene del diseño).
