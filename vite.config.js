import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600, 700],
                }),
                bunny('Playfair Display', {
                    weights: [400, 600, 700],
                }),
                bunny('Space Grotesk', {
                    weights: [500, 600, 700],
                }),
                bunny('Lora', {
                    weights: [400, 500, 600, 700],
                }),
                bunny('Cormorant Garamond', {
                    weights: [500, 600, 700],
                }),
                bunny('Nunito', {
                    weights: [400, 600, 700],
                }),
                bunny('Dancing Script', {
                    weights: [600, 700],
                }),
                bunny('Syne', {
                    weights: [600, 700],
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
