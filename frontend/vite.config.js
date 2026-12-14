import { fileURLToPath, URL } from 'node:url';
import { defineConfig, loadEnv } from 'vite';
import vue from '@vitejs/plugin-vue';

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd());
  const backendUrl = (env.VITE_BACKEND_URL || 'http://127.0.0.1:8000').replace(/\/+$/, '');

  // The SPA logs in with a Laravel session cookie, which the browser sends only
  // to its own site: localhost:5174 and 127.0.0.1:8000 are two sites. The dev
  // server (and `vite preview`) forwards the API to Laravel, so for the browser
  // it is served by the SPA's own origin, as behind the production reverse
  // proxy (docs/DEPLOYMENT.md). The Host header is kept, as a proxy would.
  const proxy = Object.fromEntries(
    ['/api', '/sanctum'].map((path) => [path, { target: backendUrl, xfwd: true }]),
  );

  return {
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
    // vue-i18n's build flags: the Composition API only, no devtools in production
    define: {
      __VUE_I18N_FULL_INSTALL__: true,
      __VUE_I18N_LEGACY_API__: false,
      __INTLIFY_PROD_DEVTOOLS__: false,
    },
    resolve: {
      alias: {
        '@': fileURLToPath(new URL('./src', import.meta.url)),
      },
    },
    server: {
      // The port of FRONTEND_URL and of Sanctum's stateful domains in the backend
      port: 5174,
      strictPort: true,
      proxy,
    },
    preview: {
      port: 5174,
      strictPort: true,
      proxy,
    },
    // Vitest: components and stores run in a simulated browser
    test: {
      environment: 'jsdom',
      include: ['tests/**/*.test.js'],
      setupFiles: ['tests/setup.js'],
    },
  };
});
