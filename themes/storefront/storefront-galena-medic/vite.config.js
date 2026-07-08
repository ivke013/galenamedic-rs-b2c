import { defineConfig } from 'vite';
import { resolve } from 'path';

export default defineConfig({
  base: './',
  root: __dirname,
  build: {
    outDir: 'assets/assets/dist',
    emptyOutDir: true,
    rollupOptions: {
      input: {
        vendor: resolve(__dirname, 'assets/assets/js/entry-vendor.js'),
        app: resolve(__dirname, 'assets/assets/js/entry-app.js'),
        'vendor-css': resolve(__dirname, 'assets/assets/css/entry-vendor.css'),
      },
      output: {
        entryFileNames: '[name].js',
        chunkFileNames: '[name].js',
        assetFileNames: '[name].[ext]',
      },
    },
  },
});
