/**
 * Register the service worker so visited cards keep working offline,
 * and surface an install prompt to visitors who have not installed the app.
 */

import { readJson, withBase } from './ui.js';

const INSTALL_DISMISSED_KEY = 'aatl-install-dismissed-at';
const INSTALL_DONE_KEY = 'aatl-install-done';
const PROMPT_INTERVAL_MS = 24 * 60 * 60 * 1000;

let deferredPrompt = null;

function isInstalled() {
    return (
        localStorage.getItem(INSTALL_DONE_KEY) === '1' ||
        window.matchMedia('(display-mode: standalone)').matches ||
        navigator.standalone === true
    );
}

function shouldShowPrompt() {
    if (isInstalled()) return false;
    const last = Number(localStorage.getItem(INSTALL_DISMISSED_KEY) || '0');
    return !last || Date.now() - last > PROMPT_INTERVAL_MS;
}

function createBanner() {
    if (document.getElementById('install-banner')) return;
    const banner = document.createElement('div');
    banner.id = 'install-banner';
    banner.setAttribute('role', 'dialog');
    banner.setAttribute('aria-live', 'polite');
    banner.style.cssText =
        'position:fixed;left:12px;right:12px;bottom:12px;z-index:9999;' +
        'background:#0F3D2E;color:#fff;border-radius:12px;padding:14px 16px;' +
        'box-shadow:0 8px 30px rgba(0,0,0,0.25);display:flex;align-items:center;' +
        'gap:12px;flex-wrap:wrap;font-family:Inter,system-ui,sans-serif;font-size:14px;';

    const text = document.createElement('span');
    text.style.flex = '1 1 180px';
    text.textContent = 'Install Alpha Associates cards for quick access and offline use.';
    banner.append(text);

    const installBtn = document.createElement('button');
    installBtn.type = 'button';
    installBtn.textContent = 'Install';
    installBtn.style.cssText =
        'min-height:40px;padding:0 14px;border-radius:8px;border:0;background:#fff;' +
        'color:#0F3D2E;font-weight:600;cursor:pointer;';
    installBtn.addEventListener('click', async () => {
        if (!deferredPrompt) return;
        deferredPrompt.prompt();
        const choice = await deferredPrompt.userChoice;
        if (choice.outcome === 'accepted') {
            localStorage.setItem(INSTALL_DONE_KEY, '1');
            banner.remove();
        } else {
            localStorage.setItem(INSTALL_DISMISSED_KEY, String(Date.now()));
            banner.remove();
        }
        deferredPrompt = null;
    });
    banner.append(installBtn);

    const laterBtn = document.createElement('button');
    laterBtn.type = 'button';
    laterBtn.textContent = 'Later';
    laterBtn.style.cssText =
        'min-height:40px;padding:0 14px;border-radius:8px;border:1px solid rgba(255,255,255,0.4);' +
        'background:transparent;color:#fff;cursor:pointer;';
    laterBtn.addEventListener('click', () => {
        localStorage.setItem(INSTALL_DISMISSED_KEY, String(Date.now()));
        banner.remove();
    });
    banner.append(laterBtn);

    document.body.append(banner);
}

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    deferredPrompt = event;
    if (shouldShowPrompt()) {
        // Defer slightly so the page renders first.
        setTimeout(createBanner, 1500);
    }
});

window.addEventListener('appinstalled', () => {
    localStorage.setItem(INSTALL_DONE_KEY, '1');
    deferredPrompt = null;
    const banner = document.getElementById('install-banner');
    if (banner) banner.remove();
});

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
