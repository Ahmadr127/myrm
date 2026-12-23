import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { local } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

const instrumentSans = (weight) => [
    `resources/fonts/instrument-sans/instrument-sans-${weight}.woff2`,
    `resources/fonts/instrument-sans/instrument-sans-${weight}.woff`,
];

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                local('Instrument Sans', {
                    variants: [400, 500, 600].map((weight) => ({
                        src: instrumentSans(weight),
                        weight,
                        style: 'normal',
                    })),
                    optimizedFallbacks: false,
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
