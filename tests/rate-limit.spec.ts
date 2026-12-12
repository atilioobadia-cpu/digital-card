import { expect, test } from '@playwright/test';
import { ADMIN_PASSWORD, clearLoginLockout } from './helpers';

const CSRF_PATTERN = /id="admin-data">([\s\S]*?)<\/script>/;

async function csrf(request: import('@playwright/test').APIRequestContext) {
    const page = await request.get('/secure');
    const html = await page.text();
    const match = html.match(CSRF_PATTERN);
    expect(match).not.toBeNull();
    return JSON.parse(match![1]).csrf as string;
}

test.describe('sign-in throttling', () => {
    test.beforeAll(() => clearLoginLockout());
    test.afterAll(() => clearLoginLockout());

    test('locks the IP after five failures and unlocks when cleared', async ({ request }) => {
        const token = await csrf(request);

        const statuses: number[] = [];
        for (let attempt = 0; attempt < 5; attempt++) {
            const response = await request.post('/api/secure/login', {
                headers: { 'X-CSRF-Token': token },
                data: { password: `wrong-${attempt}` },
            });
            statuses.push(response.status());
        }
        expect(statuses).toEqual([401, 401, 401, 401, 429]);

        const blocked = await request.post('/api/secure/login', {
            headers: { 'X-CSRF-Token': token },
            data: { password: ADMIN_PASSWORD },
        });
        expect(blocked.status()).toBe(429);
        expect(blocked.headers()['retry-after']).toBe('900');
        expect((await blocked.json()).error).toBe('rate_limited');

        clearLoginLockout();

        const unlocked = await request.post('/api/secure/login', {
            headers: { 'X-CSRF-Token': token },
            data: { password: ADMIN_PASSWORD },
        });
        expect(unlocked.status()).toBe(200);
        expect((await unlocked.json()).authenticated).toBe(true);
    });
});
