import { expect, test } from '@playwright/test';
import { DEMO_ABEL, DEMO_BARAKA } from './helpers';

test.describe('public directory', () => {
    test('home page exposes search and no horizontal overflow', async ({ page }) => {
        await page.goto('/cards');

        await expect(page.getByRole('heading', { name: 'Business Cards' })).toBeVisible();
        await expect(page.getByRole('combobox', { name: 'Search staff by name' })).toBeVisible();
        await expect(page.getByRole('link', { name: 'Skip to content' })).toHaveCount(1);

        const overflow = await page.evaluate(
            () => document.documentElement.scrollWidth - window.innerWidth
        );
        expect(overflow).toBeLessThanOrEqual(1);
    });

    test('debounced search finds demo staff and opens the card', async ({ page }) => {
        await page.goto('/cards');
        const input = page.getByRole('combobox', { name: 'Search staff by name' });

        await input.fill('ab');
        await expect(page.getByRole('option', { name: /Demo Abel Mwakalinga/ })).toBeVisible();
        await expect(page.locator('#search-status')).toContainText('1 person found');

        await page.getByRole('option', { name: /Demo Abel Mwakalinga/ }).click();
        await expect(page).toHaveURL(new RegExp(`/c/${DEMO_ABEL}$`));
        await expect(page.getByRole('heading', { name: 'Demo Abel Mwakalinga' })).toBeVisible();
    });

    test('single letters are rejected and unknown names show the dialog', async ({ page }) => {
        await page.goto('/cards');
        const input = page.getByRole('combobox', { name: 'Search staff by name' });

        await input.fill('a');
        await expect(page.locator('#search-status')).toContainText('Type at least 2 letters');

        await input.fill('zzzz');
        await expect(page.locator('#search-status')).toContainText('No staff found');
        await input.press('Enter');
        await expect(page.locator('#not-registered-modal')).toBeVisible();
        await expect(page.getByRole('heading', { name: 'Not Registered' })).toBeVisible();
        await page.getByRole('button', { name: 'OK' }).click();
        await expect(page.locator('#not-registered-modal')).toBeHidden();
    });

    test('keyboard navigation selects the first result', async ({ page }) => {
        await page.goto('/cards');
        const input = page.getByRole('combobox', { name: 'Search staff by name' });

        await input.fill('ab');
        await expect(page.getByRole('option').first()).toBeVisible();
        await input.press('ArrowDown');
        await expect(input).toHaveAttribute('aria-activedescendant', 'search-result-0');
        await input.press('Enter');
        await expect(page).toHaveURL(/\/c\/[a-z0-9-]+$/);
    });

    test('unknown card links return the not-registered experience', async ({ page }) => {
        const response = await page.goto(`/c/${DEMO_BARAKA}-missing`);
        expect(response?.status()).toBe(404);
        await expect(page.getByText('Card not found')).toBeVisible();
        await expect(page.locator('#not-registered-modal')).toBeVisible();
    });

    test('shared links on the home page resolve or explain missing names', async ({ page }) => {
        await page.goto(`/cards?s=${DEMO_ABEL}`);
        await expect(page).toHaveURL(new RegExp(`/c/${DEMO_ABEL}$`));

        await page.goto('/cards?s=not-a-real-person');
        await expect(page.locator('#not-registered-modal')).toBeVisible();
    });

    test('card page shows contact actions without overflow', async ({ page }) => {
        await page.goto(`/c/${DEMO_ABEL}`);

        await expect(page.getByRole('heading', { name: 'Demo Abel Mwakalinga' })).toBeVisible();
        await expect(page.getByText('Senior Accountant')).toBeVisible();
        await expect(page.getByRole('link', { name: /Save contact/ })).toHaveAttribute(
            'href',
            `/api/vcard/${DEMO_ABEL}`
        );

        const tel = page.locator('a[href^="tel:"]');
        await expect(tel).toHaveAttribute('href', 'tel:+255712000111');

        const whatsapp = page.locator('a[href^="https://wa.me/"]');
        await expect(whatsapp).toHaveAttribute('href', 'https://wa.me/255712000111');

        await expect(page.locator('.qr-canvas')).toBeVisible();

        const overflow = await page.evaluate(
            () => document.documentElement.scrollWidth - window.innerWidth
        );
        expect(overflow).toBeLessThanOrEqual(1);
    });
});
