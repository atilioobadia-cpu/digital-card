import { execFileSync } from 'node:child_process';
import { expect, type Page } from '@playwright/test';
import { PNG } from 'pngjs';
import jsQR from 'jsqr';

export const ADMIN_PASSWORD = process.env.AATL_ADMIN_PASSWORD ?? 'AatlDemo2026!';
export const BASE_URL = 'http://127.0.0.1:8090';
export const DEMO_ABEL = 'demo-abel-mwakalinga';
export const DEMO_NEEMA = 'demo-neema-mushi';
export const DEMO_BARAKA = 'demo-baraka-kweka';

/** Run a PHP maintenance script from the project root. */
export function runPhp(script: string) {
    return execFileSync('php', [script], { cwd: process.cwd(), encoding: 'utf8' });
}

export function clearLoginLockout() {
    runPhp('scripts/clear-login-lockout.php');
}

/** Sign in through the real login form and wait for the admin table. */
export async function signIn(page: Page) {
    await page.goto('/secure');
    const html = await page.content();
    const match = html.match(/id="admin-data">([\s\S]*?)<\/script>/);
    const csrf = JSON.parse(match![1]).csrf as string;

    const req = await page.request.post('/api/secure/otp/request', {
        headers: { 'X-CSRF-Token': csrf },
        data: { email: 'atilioobadia@gmail.com' },
    });
    const { debug_code } = await req.json();

    await page.locator('#otp-field').evaluate((node) => node.removeAttribute('hidden'));
    await page.locator('#verify-otp-button').evaluate((node) => node.removeAttribute('hidden'));
    await page.locator('#login-code').fill(debug_code);

    await page.getByRole('button', { name: 'Verify code' }).click();
    await expect(page.locator('#staff-table-body')).toBeVisible();
}

/** Extract the admin JSON payload (csrftoken and paths) from the page. */
export async function adminPayload(page: Page) {
    const raw = await page.locator('#admin-data').textContent();
    return JSON.parse(raw || '{}') as { authenticated: boolean; csrf: string; basePath: string };
}

/** A unique, valid Tanzanian mobile number for test rows. */
export function uniquePhone(): string {
    const tail = String(Date.now()).slice(-6).padStart(6, '0');
    return `0712${tail}`;
}

export function uniqueName(prefix: string): string {
    return `${prefix} ${Date.now().toString().slice(-6)}`;
}

/** Minimal valid PNG generated in memory for photo-upload tests. */
export function tinyPng(): Buffer {
    const size = 48;
    const png = new PNG({ width: size, height: size });
    for (let y = 0; y < size; y++) {
        for (let x = 0; x < size; x++) {
            const offset = (size * y + x) << 2;
            png.data[offset] = 15;
            png.data[offset + 1] = 61 + Math.round((x / size) * 80);
            png.data[offset + 2] = 46;
            png.data[offset + 3] = 255;
        }
    }
    return PNG.sync.write(png);
}

/** Decode the payload of a PNG QR code. */
export function decodeQr(buffer: Buffer): string {
    const png = PNG.sync.read(buffer);
    const result = jsQR(new Uint8ClampedArray(png.data), png.width, png.height);
    return result?.data ?? '';
}
