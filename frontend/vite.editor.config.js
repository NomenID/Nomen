import { fileURLToPath, URL } from 'node:url';
import { defineConfig } from 'vite';

export default defineConfig({
    build: {
        outDir: fileURLToPath(new URL('../public/assets/dist/editor', import.meta.url)),
        emptyOutDir: true,
        lib: {
            entry: fileURLToPath(new URL('src/entries/editor.js', import.meta.url)),
            name: 'NomenCodeEditorAssets',
            formats: ['iife'],
            fileName: () => 'editor.js',
            cssFileName: 'editor',
        },
        cssCodeSplit: false,
    },
});
