import { fileURLToPath, URL } from 'node:url';
import { defineConfig } from 'vite';
import vue from '@vitejs/plugin-vue';

export default defineConfig({
  css: {
    preprocessorOptions: {
      scss: {
        additionalData: `
        @use '@/assets/style/generals/mixins' as *;
        @use '@/assets/style/generals/variables' as *;
        `,
      },
    },
  },
  plugins: [vue()],
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url)),
    },
  },
  server: {
    // 5173 is taken by the backend's Vite (laravel-vite-plugin)
    port: 5174,
    strictPort: true,
  },
});
