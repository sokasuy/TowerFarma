import laravel from 'laravel-vite-plugin';
import { defineConfig, lazyPlugins } from 'vite-plus';

export default defineConfig({
    plugins: lazyPlugins(() => [
        laravel({
            input: ['resources/css/adminlte.css', 'resources/js/adminlte.js'],
            refresh: true,
        }),
    ]),
    server: {
        watch: {
            ignored: [
                '**/.agents/**',
                '**/resources/attachment/**',
                '**/.claude/**',
                '**/.cursor/**',
                '**/.junie/**',
                '**/vendor/**',
            ],
        },
    },
    lint: {
        ignorePatterns: [
            'vendor/**',
            'node_modules/**',
            'public/**',
            // Stub terbitan `adminlte:install`.
            'resources/js/adminlte.js',
        ],
        options: {
            denyWarnings: true,
        },
    },
    fmt: {
        printWidth: 80,
        tabWidth: 4,
        singleQuote: true,
        semi: true,
        singleAttributePerLine: false,
        htmlWhitespaceSensitivity: 'css',
        ignorePatterns: [
            '.github/**',
            'CHANGELOG.md',
            'composer.json',
            'resources/css/adminlte.css',
            'resources/js/adminlte.js',
            'resources/views/**',
        ],
    },
});
