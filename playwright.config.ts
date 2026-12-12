import { defineConfig, devices } from '@playwright/test';

const PORT = 8090;
const BASE_URL = `http://127.0.0.1:${PORT}`;

export default defineConfig({
    testDir: './tests',
    fullyParallel: false,
    workers: 1,
    retries: 0,
    timeout: 60_000,
    expect: { timeout: 8_000 },
    reporter: [
        ['list'],
        ['html', { open: 'never', outputFolder: 'playwright-report' }],
    ],
    globalSetup: './tests/global-setup.ts',
    use: {
        baseURL: BASE_URL,
        // Use the full Chromium build rather than the stripped headless shell.
        // Both ship with Playwright, but the shell can crash on some Windows
        // hosts while the full browser is stable.
        channel: 'chromium',
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
        video: 'off',
    },
    webServer: {
        command: `php -S 127.0.0.1:${PORT} -t public public/router.php`,
        url: `${BASE_URL}/api/search?q=ab`,
        reuseExistingServer: true,
        timeout: 60_000,
    },
    projects: [
        {
            name: 'desktop-1280x800',
            use: { ...devices['Desktop Chrome'], viewport: { width: 1280, height: 800 } },
        },
        {
            name: 'mobile-390x844',
            use: { ...devices['Pixel 7'], viewport: { width: 390, height: 844 } },
        },
    ],
});
