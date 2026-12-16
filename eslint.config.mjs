import js from '@eslint/js';
import pluginVue from 'eslint-plugin-vue';
import globals from 'globals';
import { defineConfig, globalIgnores } from 'eslint/config';

// Correctness rules only (JavaScript recommended + Vue essential): formatting is Prettier's.
export default defineConfig([
    globalIgnores([
        '**/node_modules/**',
        '**/dist/**',
        'backend/vendor/**',
        'backend/public/**',
        'backend/storage/**',
    ]),

    {
        files: ['**/*.{js,mjs,vue}'],
        languageOptions: {
            ecmaVersion: 'latest',
            sourceType: 'module',
            globals: globals.browser,
        },
    },

    js.configs.recommended,
    pluginVue.configs['flat/essential'],

    {
        files: [
            'eslint.config.mjs',
            'scripts/**/*.mjs',
            'tests/**/*.mjs',
            '**/vite.config.{js,mjs}',
        ],
        languageOptions: {
            globals: globals.node,
        },
    },
]);
