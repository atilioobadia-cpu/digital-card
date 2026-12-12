import { expect, test } from '@playwright/test';
import { DEMO_ABEL, DEMO_NEEMA } from './helpers';

test.describe('PWA and offline support', () => {
    test('manifest is valid and every icon exists', async ({ request }) => {
        const response = await request.get('/manifest.webmanifest');
        expect(response.status()).toBe(200);
        const manifest = await response.json();

        expect(manifest.name).toBe('AATL Digital Business Cards');
        expect(manifest.display).toBe('standalone');
        expect(manifest.icons.length).toBeGreaterThanOrEqual(3);
        expect(manifest.icons.map((icon: { purpose?: string }) => icon.purpose)).toContain(
            'maskable'
        );

        for (const icon of manifest.icons as { src: string }[]) {
            const asset = await request.get(`/${icon.src}`);
            expect(asset.status(), icon.src).toBe(200);
            expect(asset.headers()['content-type']).toContain('image/png');
        }
    });

    test('a visited card keeps working offline', async ({ page, context }) => {
        await page.goto(`/c/${DEMO_ABEL}`);
        await expect(page.getByRole('heading', { name: 'Demo Abel Mwakalinga' })).toBeVisible();

        const controlled = await page.evaluate(async () => {
            const registration = await navigator.serviceWorker.ready;
            return Boolean(registration.active);
        });
        expect(controlled).toBe(true);

        // Reload once so the installed worker controls this page, then go offline.
        await page.reload();
        await page.waitForFunction(() => navigator.serviceWorker.controller !== null);

        await context.setOffline(true);
        await page.reload();
        await expect(page.getByRole('heading', { name: 'Demo Abel Mwakalinga' })).toBeVisible();

        // A card that was never visited falls back to the offline page.
        await page.goto(`/c/${DEMO_NEEMA}`);
        await expect(page.getByRole('heading', { name: 'You are offline' })).toBeVisible();
    });

    test('the service worker never caches admin responses', async ({ page }) => {
        await page.goto('/');
        await page.evaluate(async () => {
            await navigator.serviceWorker.ready;
        });
        await page.goto('/secure');
        await page.evaluate(async () => {
            await navigator.serviceWorker.ready;
        });

        const cachedAdmin = await page.evaluate(async () => {
            const keys = await caches.keys();
            let found = false;
            for (const key of keys) {
                const cache = await caches.open(key);
                const requests = await cache.keys();
                if (
                    requests.some((request) => {
                        const pathname = new URL(request.url).pathname;
                        return (
                            pathname === '/secure' ||
                            pathname.startsWith('/secure/') ||
                            pathname.startsWith('/api/')
                        );
                    })
                ) {
                    found = true;
                }
            }
            return found;
        });

        expect(cachedAdmin).toBe(false);
    });
});
