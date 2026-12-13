import { expect, test } from '@playwright/test';
import {
    clearLoginLockout,
    signIn,
    tinyPng,
    uniqueName,
    uniquePhone,
} from './helpers';

test.describe('staff admin', () => {
    test.beforeAll(() => clearLoginLockout());
    test.afterAll(() => clearLoginLockout());

    test('login rejects a wrong code, then signs in and out', async ({ page }) => {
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
        await page.locator('#login-code').fill('000000');
        await page.getByRole('button', { name: 'Verify code' }).click();
        await expect(page.locator('#login-error')).toContainText('not correct');

        await page.locator('#otp-field').evaluate((node) => node.removeAttribute('hidden'));
        await page.locator('#verify-otp-button').evaluate((node) => node.removeAttribute('hidden'));
        await page.locator('#login-code').fill(debug_code);
        await page.getByRole('button', { name: 'Verify code' }).click();
        await expect(page.locator('#staff-table-body')).toBeVisible();
        await expect(page.getByRole('button', { name: 'Add Staff' })).toBeVisible();

        await page.getByRole('button', { name: 'Log out' }).click();
        await expect(page.locator('#login-form')).toBeVisible();
    });

    test('filter narrows the staff table and explains empty results', async ({ page }) => {
        await signIn(page);
        const filter = page.locator('#staff-filter');

        await filter.fill('Demo Abel');
        await expect(
            page.locator('#staff-table-body tr').filter({ hasText: 'Demo Abel Mwakalinga' })
        ).toBeVisible();
        await expect(page.locator('#staff-table-body tr')).toHaveCount(1);

        await filter.fill('no-such-staff-xyz');
        await expect(page.locator('#staff-table-body .table-empty')).toContainText(
            'No staff match this search'
        );
    });

    test('creates, edits, deactivates and deletes a staff member', async ({ page }) => {
        const name = uniqueName('Test Person');
        const phone = uniquePhone();

        await signIn(page);
        await page.getByRole('button', { name: 'Add Staff' }).click();
        await expect(page.locator('#staff-modal')).toBeVisible();

        await page.locator('#staff-name').fill(name);
        await page.locator('#staff-title').fill('Quality Analyst');
        await page.locator('#staff-branch').selectOption('Mwanza');
        await page.locator('#staff-phone').fill(phone);
        await page.locator('#staff-whatsapp').fill(phone);
        await page.locator('#staff-email').fill('test.person@example.com');
        await page.locator('#staff-photo').setInputFiles({
            name: 'photo.png',
            mimeType: 'image/png',
            buffer: tinyPng(),
        });
        await expect(page.locator('#photo-preview-image')).toBeVisible();
        await page.locator('#staff-save-button').click();

        await expect(page.locator('#toast')).toContainText('Staff member added');
        const row = page.locator('#staff-table-body tr').filter({ hasText: name });
        await expect(row).toBeVisible();

        const listResponse = await page.request.get(
            `/api/secure/staff?q=${encodeURIComponent(name)}`
        );
        const list = await listResponse.json();
        const staff = list.staff[0] as {
            id: number;
            slug: string;
            photoUrl: string;
            cardUrl: string;
        };

        expect(staff.photoUrl).toContain('/media/photo/');
        const card = await page.request.get(staff.cardUrl);
        expect(card.status()).toBe(200);

        const publicCard = await (await page.request.get(`/api/staff/${staff.slug}`)).json();
        expect(publicCard.staff.photo).toContain('/media/photo/');
        const photo = await page.request.get(publicCard.staff.photo);
        expect(photo.status()).toBe(200);
        expect(photo.headers()['content-type']).toBe('image/png');

        await row.getByRole('button', { name: 'Edit' }).click();
        await expect(page.locator('#staff-modal-title')).toHaveText('Edit staff');
        await page.locator('#staff-title').fill('Updated Analyst');
        await page.locator('#staff-save-button').click();
        await expect(page.locator('#toast')).toContainText('Staff member updated');
        await expect(row).toContainText('Updated Analyst');

        await row.getByRole('button', { name: 'Deactivate' }).click();
        await expect(row.locator('.status-badge')).toHaveText('Inactive');
        const inactiveCard = await page.request.get(staff.cardUrl);
        expect(inactiveCard.status()).toBe(404);

        await row.getByRole('button', { name: 'Activate' }).click();
        await expect(row.locator('.status-badge')).toHaveText('Active');

        await row.getByRole('button', { name: 'Delete' }).click();
        await expect(page.locator('#confirm-modal')).toBeVisible();
        await page.locator('#confirm-action').click();
        await expect(page.locator('#toast')).toContainText('Staff member deleted');
        await expect(row).toHaveCount(0);
    });

    test('previews invalid rows and imports only the valid ones', async ({ page }) => {
        const name = uniqueName('Test Import');
        const phone = uniquePhone();
        const csv = [
            'name,title,branch,phone,email',
            `${name},Imported,Mwanza,${phone},import@example.com`,
            'Broken Row,,Arusha,,',
        ].join('\n');

        await signIn(page);
        await page.getByRole('button', { name: 'Import CSV' }).click();
        await expect(page.locator('#import-modal')).toBeVisible();

        await page.locator('#import-file').setInputFiles({
            name: 'staff.csv',
            mimeType: 'text/csv',
            buffer: Buffer.from(csv, 'utf8'),
        });
        await page.locator('#import-preview-button').click();

        await expect(page.locator('#import-summary')).toHaveText(
            '1 ready · 0 duplicates · 1 error'
        );
        await expect(page.locator('#import-preview-body')).toContainText(name);
        await expect(page.locator('#import-preview-body')).toContainText('Error');

        await page.locator('#import-commit-button').click();
        await expect(page.locator('#import-result')).toContainText('Imported 1 staff member');

        await page.locator('#import-modal').getByRole('button', { name: 'Cancel' }).click();
        const row = page.locator('#staff-table-body tr').filter({ hasText: name });
        await expect(row).toBeVisible();

        await row.getByRole('button', { name: 'Delete' }).click();
        await expect(page.locator('#confirm-modal')).toBeVisible();
        await page.locator('#confirm-action').click();
        await expect(page.locator('#toast')).toContainText('Staff member deleted');
        await expect(row).toHaveCount(0);
    });

    test('rejects an unsupported photo type in the form', async ({ page }) => {
        await signIn(page);
        await page.getByRole('button', { name: 'Add Staff' }).click();
        await page.locator('#staff-photo').setInputFiles({
            name: 'notes.txt',
            mimeType: 'text/plain',
            buffer: Buffer.from('not an image'),
        });

        await expect(page.locator('[data-error-for="photo"]')).toHaveText(
            'Choose a JPG, PNG or WebP image.'
        );
        await expect(page.locator('#staff-photo')).toHaveValue('');
        await page.locator('#staff-modal').getByRole('button', { name: 'Cancel' }).click();
    });
});
