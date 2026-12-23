import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/store.css',
                'resources/css/admin.css',
                'resources/js/app.js',
                'resources/js/admin-dashboard.js',
                'resources/js/admin-products.js',
                'resources/js/admin-categories.js',
                'resources/js/admin-orders.js',
                'resources/js/admin-reports.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
