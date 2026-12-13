import { expect, test } from '@playwright/test';
import { adminPayload, clearLoginLockout, signIn, uniqueName, uniquePhone } from './helpers';

const CSRF_PATTERN = /id="admin-data">([\s\S]*?)<\/script>/;

async function csrfFor(request: import('@playwright/test').APIRequestContext) {
    const page = await request.get('/secure');
    const html = await page.text();
    const match = html.match(CSRF_PATTERN);
    expect(match).not.toBeNull();
    return {
        csrf: JSON.parse(match![1]).csrf as string,
        cookie: page.headers()['set-cookie'] ?? '',
    };
}

test.describe('security boundaries', () => {
    test.beforeAll(() => clearLoginLockout());
    test.afterAll(() => clearLoginLockout());

    test('admin APIs require a session and a CSRF token', async ({ request }) => {
        const unauthorized = await request.get('/api/secure/staff');
        expect(unauthorized.status()).toBe(401);
        expect((await unauthorized.json()).error).toBe('unauthorized');

        await csrfFor(request);

        const noToken = await request.post('/api/secure/otp/request', {
            data: { email: 'atilioobadia@gmail.com' },
        });
        expect(noToken.status()).toBe(403);
        expect((await noToken.json()).error).toBe('csrf_failed');

        const wrongToken = await request.post('/api/secure/otp/request', {
            headers: { 'X-CSRF-Token': 'not-the-token' },
            data: { email: 'atilioobadia@gmail.com' },
        });
        expect(wrongToken.status()).toBe(403);
    });

    test('successful sign-in rotates the session cookie and sets safe flags', async ({
        request,
    }) => {
        const { csrf, cookie: beforeCookie } = await csrfFor(request);

        const otpRequest = await request.post('/api/secure/otp/request', {
            headers: { 'X-CSRF-Token': csrf },
            data: { email: 'atilioobadia@gmail.com' },
        });
        expect(otpRequest.status()).toBe(200);
        const { debug_code } = await otpRequest.json();

        const login = await request.post('/api/secure/otp/verify', {
            headers: { 'X-CSRF-Token': csrf },
            data: { code: debug_code },
        });
        expect(login.status()).toBe(200);

        const cookies = login.headers()['set-cookie'] ?? '';
        expect(cookies).toContain('AATLADMIN=');
        expect(cookies.toLowerCase()).toContain('httponly');
        expect(cookies.toLowerCase()).toContain('samesite=strict');
        expect(cookies).not.toBe(beforeCookie);

        const session = await request.get('/api/secure/session');
        expect((await session.json()).authenticated).toBe(true);
    });

    test('public pages send hardening headers and hide private files', async ({ request }) => {
        const page = await request.get('/');
        expect(page.status()).toBe(200);
        const headers = page.headers();
        expect(headers['x-content-type-options']).toBe('nosniff');
        expect(headers['x-frame-options']).toBe('DENY');
        expect(headers['referrer-policy']).toBe('strict-origin-when-cross-origin');
        expect(headers['content-security-policy']).toContain("default-src 'self'");
        expect(headers['content-security-policy']).toContain("object-src 'none'");
        expect(headers['x-robots-tag']).toContain('noindex');
        expect(headers['strict-transport-security']).toBeUndefined();

        const env = await request.get('/.env');
        expect(env.status()).toBe(404);
        expect(await env.text()).not.toContain('ADMIN_PASSWORD');

        const traversal = await request.get('/%2e%2e/%2e%2e/Windows/win.ini');
        expect(traversal.status()).not.toBe(200);
        expect(await traversal.text()).not.toContain('[fonts]');
    });

    test('search results expose only public fields', async ({ request }) => {
        const response = await request.get('/api/search?q=Demo%20Abel');
        expect(response.status()).toBe(200);
        expect(response.headers()['cache-control']).toContain('no-store');

        const body = await response.json();
        expect(body.results).toHaveLength(1);
        expect(Object.keys(body.results[0]).sort()).toEqual(['name', 'photo', 'slug', 'title']);
        expect(body.results[0].phone).toBeUndefined();
        expect(body.results[0].email).toBeUndefined();
    });

    test('stored names render as text, never as executable markup', async ({ page }) => {
        const name = `${uniqueName('Test XSS')} <script>window.__xss=1</script>`;
        const phone = uniquePhone();

        await signIn(page);
        const { csrf } = await adminPayload(page);
        const create = await page.request.post('/api/secure/staff', {
            headers: { 'X-CSRF-Token': csrf },
            multipart: {
                name,
                title: 'Security Test',
                branch: 'Mwanza',
                phone,
                active: '1',
            },
        });
        expect(create.status()).toBe(201);
        const created = (await create.json()).staff as { id: number; slug: string };

        const errors: string[] = [];
        page.on('pageerror', (error) => errors.push(error.message));

        await page.goto(`/c/${created.slug}`);
        await expect(page.locator('.card-name')).toContainText('<script>');
        expect(await page.evaluate(() => (window as { __xss?: number }).__xss)).toBeUndefined();
        expect(errors).toEqual([]);

        const del = await page.request.post(`/api/secure/staff/${created.id}/delete`, {
            headers: { 'X-CSRF-Token': csrf },
        });
        expect(del.status()).toBe(200);
    });
});
