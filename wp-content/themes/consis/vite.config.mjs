/**
 * Vite del tema Consis.
 *
 * Entradas:
 *  - src/scss/main.scss   CSS base (tokens, reset, tipografía, utilidades, fondos)
 *  - src/js/main.js       JS base (módulo ES)
 *  - src/scss/widgets/*.scss y src/js/widgets/*.js (opcional): entradas sueltas
 *    por componente del tema. Los widgets de Elementor viven en consis-core,
 *    que tiene su propio Vite con la misma convención.
 *
 * Salida: dist/assets/[name]-[hash].(css|js) y dist/manifest.json (lo lee
 * inc/Core/Assets.php).
 */
import { defineConfig } from 'vite';
import { globSync } from 'node:fs';
import { resolve } from 'node:path';

const root = import.meta.dirname;

const optional = ['src/scss/widgets/*.scss', 'src/js/widgets/*.js']
  .flatMap((pattern) => globSync(pattern, { cwd: root }))
  .map((file) => file.replaceAll('\\', '/'));

const input = Object.fromEntries(
  ['src/scss/main.scss', 'src/js/main.js', ...optional].map((file) => {
    const [, kind, name] = file.match(/src\/(scss|js)\/(?:widgets\/)?(.+)\.\w+$/);
    return [`${kind === 'scss' ? 'css' : 'js'}-${name}`, resolve(root, file)];
  }),
);

export default defineConfig({
  root,
  base: './',
  publicDir: false,
  css: {
    preprocessorOptions: {
      scss: { api: 'modern-compiler' },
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
