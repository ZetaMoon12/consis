# Consis International – guía para Claude

Sitio WordPress. Convenciones, inventario y puesta en marcha: ver `README.md`. Responde siempre en español.

## Modelo de trabajo con subagentes

**Opus (la sesión principal) es el director.** Planifica, reparte, revisa y desbloquea. Sonnet (implementación y revisión) y Haiku (búsqueda, verificación, documentación) hacen el trabajo pesado.

### Agentes (`.claude/agents/`)

| Agente | Modelo | Úsalo para |
| --- | --- | --- |
| `explore` | Haiku | Buscar/leer código, localizar usos, listar archivos (solo lectura). |
| `qa` | Haiku | Verificar tras un cambio: `php -l`, build, `debug.log`, URLs clave. No modifica nada. |
| `docs` | Haiku | Mantener README/inventario y documentación. Solo `.md`. |
| `implementer` | Sonnet | Cambios acotados generales que no encajan en un especialista. |
| `frontend` | Sonnet | SCSS, tokens, JS de interfaz, animaciones, responsive, accesibilidad visual. |
| `elementor-widget` | Sonnet | Crear/modificar widgets de Elementor en `consis-core`. |
| `php-wp` | Sonnet | Backend WordPress: CPTs, ACF por código, hooks, repositorios, plantillas, WP-CLI. |
| `seo-content` | Sonnet | SEO técnico (meta, Open Graph, JSON-LD, sitemap) y redacción de contenido. |
| `reviewer` | Sonnet | Revisión de código de solo lectura (bugs, seguridad WP, convenciones). |

### Qué agente elegir

- Falta contexto → `explore` primero.
- Cambio visual → `frontend`; widget nuevo o modificado → `elementor-widget` (y `frontend` si el estilo es grande).
- Lógica PHP/datos → `php-wp`. Texto, meta o SEO → `seo-content`.
- Cambio que cruza varias áreas → Opus lo divide y asigna cada parte a su especialista.
- Flujo habitual: `explore` → especialista(s) → `qa` → `reviewer` → `docs` si cambió el inventario o las convenciones → Opus revisa y cierra.
- `reviewer` y `qa` nunca editan: si encuentran fallos, Opus reparte la corrección.

### Cómo delegar (Opus)

1. Entiende la petición y, si hace falta, pide a `explore` el contexto antes de decidir.
2. Divide el trabajo en tareas pequeñas e independientes. Lanza en paralelo las que no dependan entre sí.
3. Cada encargo debe ser autosuficiente: objetivo, archivos concretos, convenciones a respetar, criterio de aceptación y qué NO tocar. El subagente no ve esta conversación.
4. Opus se queda con: decisiones de arquitectura, diseño ambiguo, cambios que cruzan tema y plugin, y la revisión final. No delegues el juicio.
5. Revisa el resultado de cada subagente (lee el diff, no solo su resumen) antes de darlo por bueno.

### Cómo escalar bloqueos hacia Opus

Todos los agentes terminan con `BLOQUEO` cuando se atascan. Los subagentes no pueden invocar a Opus ni a otros subagentes, así que escalan devolviendo un bloque `BLOQUEO` (tarea, qué intentó, error exacto, opciones, qué necesita). Cuando recibas uno, Opus:

1. Diagnostica: lee el código afectado y decide la solución o la aclaración.
2. Vuelve a delegar con una guía concreta (la decisión tomada, los pasos y los archivos), o resuelve él mismo si es pequeño o delicado.
3. Si el mismo subagente se bloquea dos veces con la misma tarea, Opus la reparte distinto (la divide) o la hace él.
4. Si la decisión cambia el alcance o el diseño que pidió el usuario, pregunta al usuario antes de seguir.

### Reglas generales

- Nunca commit, push ni cambios en `wp-config.php`, base de datos o producción sin que el usuario lo pida.
- Tras un cambio de SCSS/JS compilable, ejecutar `npm run build` en el tema o plugin afectado y vaciar la caché (ver README).
