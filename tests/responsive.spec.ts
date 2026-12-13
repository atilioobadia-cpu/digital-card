import { expect, test } from '@playwright/test';
import { DEMO_ABEL } from './helpers';

const VIEWPORTS = [
    { width: 320, height: 568 },
    { width: 360, height: 640 },
    { width: 390, height: 844 },
    { width: 414, height: 896 },
    { width: 768, height: 1024 },
    { width: 1280, height: 800 },
];

async function overflowAt(page: import('@playwright/test').Page, path: string) {
    await page.goto(path);
    await expect(page.locator('body')).toBeVisible();
    const overflow = await page.evaluate(
        () => document.documentElement.scrollWidth - window.innerWidth
    );
    expect(overflow, `${path} overflows horizontally`).toBeLessThanOrEqual(1);
}

test.describe('responsive layout', () => {
    for (const viewport of VIEWPORTS) {
        test(`pages fit a ${viewport.width}x${viewport.height} screen`, async ({ page }) => {
            await page.setViewportSize(viewport);
            for (const path of ['/', '/cards', `/c/${DEMO_ABEL}`, '/events', '/secure']) {
                await overflowAt(page, path);
            }
        });
    }

    test('the card no longer shows a brand logo, only the staff portrait', async ({ page }) => {
        await page.goto(`/c/${DEMO_ABEL}`);
        await expect(page.locator('.card-logo')).toHaveCount(0);
    });

    test('the portrait keeps a circular passport frame at every width', async ({ page }) => {
        for (const viewport of VIEWPORTS) {
            await page.setViewportSize(viewport);
            await page.goto(`/c/${DEMO_ABEL}`);

            const portrait = page.locator('.card-photo, .card-initials').first();
            const box = (await portrait.boundingBox())!;
            expect(Math.abs(box.width - box.height), 'portrait is not square').toBeLessThanOrEqual(1);
            expect(box.width).toBeGreaterThanOrEqual(84);

            const radius = await portrait.evaluate((node) => getComputedStyle(node).borderRadius);
            expect(radius).toBe('50%');
        }
    });

    test('primary actions stay comfortably tappable on phones', async ({ page }) => {
        await page.setViewportSize({ width: 360, height: 640 });
        await page.goto(`/c/${DEMO_ABEL}`);

        for (const selector of ['.card-actions a', '.card-actions button']) {
            const targets = page.locator(selector);
            const count = await targets.count();
            for (let index = 0; index < count; index++) {
                const box = (await targets.nth(index).boundingBox())!;
                expect(box.height, `${selector} ${index}`).toBeGreaterThanOrEqual(44);
            }
        }
    });
});
