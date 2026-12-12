/**
 * Register the service worker so visited cards keep working offline.
 */

import { readJson, withBase } from './ui.js';

if ('serviceWorker' in navigator) {
    const data = readJson('page-data');
    const base = data.basePath || '';

    window.addEventListener('load', () => {
        navigator.serviceWorker
            .register(withBase('/sw.js'), { scope: `${base}/`, updateViaCache: 'none' })
            .catch(() => {
                // Offline support is an enhancement; never block the page.
            });
    });
}
