import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';
import { readdirSync, existsSync } from 'node:fs';
import { join } from 'node:path';

/**
 * Collect Vite inputs for every theme that declares assets under themes/{id}/assets.
 */
function themeAssetEntries() {
    const themesRoot = 'themes';
    const entries = [];

    if (! existsSync(themesRoot)) {
        return entries;
    }

    for (const dir of readdirSync(themesRoot, { withFileTypes: true })) {
        if (! dir.isDirectory()) {
            continue;
        }

        const css = join(themesRoot, dir.name, 'assets/css/storefront.css');
        const js = join(themesRoot, dir.name, 'assets/js/storefront.js');

        if (existsSync(css)) {
            entries.push(css);
        }

        if (existsSync(js)) {
            entries.push(js);
        }
    }

    return entries;
}

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/admin.css',
                'resources/js/admin.js',
                ...themeAssetEntries(),
            ],
            refresh: true,
            fonts: [
                ...['Inter', 'DM Sans', 'Manrope', 'Plus Jakarta Sans', 'Instrument Sans', 'Poppins', 'Playfair Display', 'Fraunces']
                    .map((family) => bunny(family, { weights: [400, 500, 600, 700], preload: [{ weight: 400 }] })),
                bunny('Source Serif 4', { alias: 'source-serif', weights: [400, 500, 600, 700], preload: [{ weight: 400 }] }),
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
