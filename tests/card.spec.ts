import fs from 'node:fs';
import { expect, test } from '@playwright/test';
import { BASE_URL, DEMO_ABEL, decodeQr } from './helpers';

test.describe('business card output', () => {
    test.use({ permissions: ['clipboard-read', 'clipboard-write'] });

    test('vCard endpoint returns a valid downloadable contact', async ({ request }) => {
        const response = await request.get(`/api/vcard/${DEMO_ABEL}`);
        expect(response.status()).toBe(200);
        expect(response.headers()['content-type']).toContain('text/vcard');
        expect(response.headers()['content-disposition']).toContain(`${DEMO_ABEL}.vcf`);

        const body = await response.text();
        expect(body).toContain('BEGIN:VCARD');
        expect(body).toContain('VERSION:3.0');
        expect(body).toContain('FN:Demo Abel Mwakalinga');
        expect(body).toContain('TEL;TYPE=CELL:+255712000111');
        expect(body).toContain('EMAIL;TYPE=WORK:demo.abel@example.com');
        expect(body).toContain('END:VCARD');
    });

    test('server QR PNG decodes to the public card URL', async ({ request }) => {
        const response = await request.get(`/api/qr/${DEMO_ABEL}.png`);
        expect(response.status()).toBe(200);
        expect(response.headers()['content-type']).toBe('image/png');

        const payload = decodeQr(Buffer.from(await response.body()));
        expect(payload).toBe(`${BASE_URL}/c/${DEMO_ABEL}`);
    });

    test('save contact and QR links download the expected files', async ({ page }) => {
        await page.goto(`/c/${DEMO_ABEL}`);

        const [vcard] = await Promise.all([
            page.waitForEvent('download'),
            page.getByRole('link', { name: /Save contact/ }).click(),
        ]);
        expect(vcard.suggestedFilename()).toBe(`${DEMO_ABEL}.vcf`);
        const vcardPath = await vcard.path();
        expect(fs.readFileSync(vcardPath!, 'utf8')).toContain('FN:Demo Abel Mwakalinga');

        const [qr] = await Promise.all([
            page.waitForEvent('download'),
            page.getByRole('link', { name: /Download QR code/ }).click(),
        ]);
        expect(qr.suggestedFilename()).toBe(`${DEMO_ABEL}-qr.png`);
        expect(decodeQr(fs.readFileSync((await qr.path())!))).toBe(
            `${BASE_URL}/c/${DEMO_ABEL}`
        );
    });

    test('copy link puts the card URL on the clipboard', async ({ page }) => {
        await page.goto(`/c/${DEMO_ABEL}`);
        await page.getByRole('button', { name: 'Copy link' }).click();
        await expect(page.locator('#toast')).toContainText('Link copied');

        const clipboard = await page.evaluate(() => navigator.clipboard.readText());
        expect(clipboard).toBe(`${BASE_URL}/c/${DEMO_ABEL}`);
    });

    test('share falls back to the clipboard when Web Share is unavailable', async ({ page }) => {
        await page.addInitScript(() => {
            // Force the fallback path even if the host browser supports Web Share.
            Object.defineProperty(navigator, 'share', { value: undefined, configurable: true });
        });
        await page.goto(`/c/${DEMO_ABEL}`);
        await page.getByRole('button', { name: 'Share' }).click();
        await expect(page.locator('#toast')).toContainText('Link copied');

        const clipboard = await page.evaluate(() => navigator.clipboard.readText());
        expect(clipboard).toBe(`${BASE_URL}/c/${DEMO_ABEL}`);
    });
});
