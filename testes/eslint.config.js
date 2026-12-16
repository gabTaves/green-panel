// Regras do JavaScript: npm run lint:js confere, npm run format corrige. As mesmas do esqueleto de site.
import js from '@eslint/js';
import globals from 'globals';

export default [
    { ignores: ['vendor/', 'design/', 'testes/tmp/'] },
    js.configs.recommended,
    {
        rules: {
            'no-var': 'error',
            'prefer-const': 'error',
            eqeqeq: 'error',
        },
    },
    {
        files: ['cms/admin/**/*.js'],
        languageOptions: { globals: globals.browser },
    },
];
