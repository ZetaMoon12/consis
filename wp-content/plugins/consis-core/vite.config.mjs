/**
 * Vite del plugin consis-core.
 *
 * Entradas:
 *  - assets/src/scss/editor.scss   Estilos del panel de Elementor (siempre).
 *  - assets/src/runtime/*.js        Runtime compartido (animaciones, Lottie…).
 *  - src/Elementor/Widgets/<Nombre>/<slug>.scss|js   Una entrada por widget.
 *    Se registran como consis-widget-<slug> (ver src/Support/Assets.php) y
 *    Elementor las carga solo en las páginas que usan el widget.
 *
 * Salida: dist/assets/[name]-[hash].(css|js) + dist/manifest.json.
 */
import { defineConfig } from 'vite';
import { globSync } from 'node:fs';
import { basename, extname, resolve } from 'node:path';

const root = import.meta.dirname;

const files = [
  'assets/src/scss/editor.scss',
  'assets/src/scss/common.scss',
  ...['assets/src/runtime/*.js', 'src/Elementor/Widgets/*/*.scss', 'src/Elementor/Widgets/*/*.js']
    .flatMap((pattern) => globSync(pattern, { cwd: root }))
    .map((file) => file.replaceAll('\\', '/')),
];

const input = Object.fromEntries(
  files.map((file) => {
    const kind = extname(file) === '.scss' ? 'css' : 'js';
    const scope = file.startsWith('src/Elementor/Widgets/') ? 'widget' : 'core';
    return [`${scope}-${kind}-${basename(file, extname(file))}`, resolve(root, file)];
  }),
);

export default defineConfig({
  root,
  base: './',
  publicDir: false,
  css: {
    preprocessorOptions: {
      scss: {
        api: 'modern-compiler',
        // Mixins y breakpoints compartidos con el tema.
        loadPaths: [resolve(root, 'assets/src/scss')],
      },
    },
  },
  build: {
    outDir: 'dist',
    emptyOutDir: true,
    manifest: 'manifest.json',
    cssCodeSplit: true,
    target: 'es2020',
    cssTarget: ['chrome100', 'safari15', 'firefox100'],
    rollupOptions: {
      input,
      output: {
        entryFileNames: 'assets/[name]-[hash].js',
        chunkFileNames: 'assets/[name]-[hash].js',
        assetFileNames: 'assets/[name]-[hash][extname]',
      },
    },
  },
});
