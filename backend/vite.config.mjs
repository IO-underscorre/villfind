import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import path from 'node:path';
import { createRequire } from 'node:module';

// With npm workspaces dependencies may be hoisted to the monorepo root
// node_modules, so resolve package folders through Node instead of
// hardcoding backend/node_modules.
const require = createRequire(import.meta.url);
const packageDir = (name) => path.dirname(require.resolve(`${name}/package.json`));

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/scss/app.scss', 'resources/js/app.js', 'resources/js/cv_modal.js'],
            refresh: true,
        }),
    ],
    server: {
        port: 5173,
        strictPort: true,
    },
    resolve: {
        alias: {
            '~icons': path.join(packageDir('bootstrap-icons'), 'font'),
            '~bootstrap': packageDir('bootstrap'),
            '~resources': '/resources/',
        },
    },
});
