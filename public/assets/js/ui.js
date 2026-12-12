/**
 * Shared browser helpers: page data, base-path aware URLs, API access,
 * accessible dialogs and toasts.
 */

let cachedBasePath = null;

/** Read a JSON payload embedded by PHP. */
export function readJson(id) {
    const node = document.getElementById(id);
    if (!node) {
        return {};
    }
    try {
        return JSON.parse(node.textContent || '{}');
    } catch {
        return {};
    }
}

/** Application base path ('' or '/subdir'), read from the page payload. */
export function basePath() {
    if (cachedBasePath !== null) {
        return cachedBasePath;
    }
    const data = readJson('page-data');
    const admin = readJson('admin-data');
    cachedBasePath = data.basePath || admin.basePath || '';
    return cachedBasePath;
}

/** Prefix an application-relative path with the base path. */
export function withBase(path) {
    const base = basePath();
    return base + (path.startsWith('/') ? path : '/' + path);
}

export class ApiError extends Error {
    constructor(message, status, payload) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
        this.payload = payload || {};
    }
}

/** JSON fetch that understands the app base path and API error shape. */
export async function apiFetch(path, options = {}) {
    const headers = new Headers(options.headers || {});
    headers.set('Accept', 'application/json');

    if (options.body instanceof FormData) {
        // Let the browser set the multipart boundary.
        headers.delete('Content-Type');
    } else if (options.body !== undefined && !headers.has('Content-Type')) {
        headers.set('Content-Type', 'application/json');
    }

    const response = await fetch(withBase(path), {
        ...options,
        headers,
        credentials: 'same-origin',
    });

    let payload = null;
    const type = response.headers.get('content-type') || '';
    if (type.includes('application/json')) {
        payload = await response.json().catch(() => null);
    }

    if (!response.ok) {
        const message = (payload && payload.message) || 'Something went wrong. Please try again.';
        throw new ApiError(message, response.status, payload);
    }

    return payload;
}

/* -------------------------------------------------------------------------
   Toasts
   ------------------------------------------------------------------------- */

let toastTimer = null;

export function showToast(message) {
    let toast = document.getElementById('toast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'toast';
        toast.className = 'toast';
        toast.setAttribute('role', 'status');
        toast.setAttribute('aria-live', 'polite');
        document.body.append(toast);
    }

    toast.textContent = message;
    toast.hidden = false;
    window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(() => {
        toast.hidden = true;
    }, 3500);
}

/* -------------------------------------------------------------------------
   Dialogs
   ------------------------------------------------------------------------- */

const openDialogs = [];

function focusable(panel) {
    return Array.from(
        panel.querySelectorAll(
            'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
        )
    ).filter((node) => node.offsetParent !== null || node === document.activeElement);
}

export function openModal(id) {
    const dialog = document.getElementById(id);
    if (!dialog || !dialog.hidden) {
        return;
    }

    openDialogs.push({ dialog, previous: document.activeElement });
    dialog.hidden = false;
    document.body.classList.add('modal-open');

    const panel = dialog.querySelector('.modal-panel');
    if (panel) {
        window.requestAnimationFrame(() => {
            const target = focusable(panel)[0] || panel;
            target.focus();
        });
    }
}

export function closeModal(id) {
    const dialog = document.getElementById(id);
    if (!dialog || dialog.hidden) {
        return;
    }

    dialog.hidden = true;
    const index = openDialogs.findIndex((entry) => entry.dialog === dialog);
    let previous = null;
    if (index !== -1) {
        previous = openDialogs[index].previous;
        openDialogs.splice(index, 1);
    }

    if (openDialogs.length === 0) {
        document.body.classList.remove('modal-open');
    }

    if (previous && typeof previous.focus === 'function' && document.contains(previous)) {
        previous.focus();
    }
}

export function closeAllModals() {
    [...openDialogs].reverse().forEach((entry) => closeModal(entry.dialog.id));
}

document.addEventListener('click', (event) => {
    const closer = event.target instanceof Element ? event.target.closest('[data-modal-close]') : null;
    if (closer) {
        closeModal(closer.getAttribute('data-modal-close'));
    }
});

document.addEventListener('keydown', (event) => {
    if (openDialogs.length === 0) {
        return;
    }
    const current = openDialogs[openDialogs.length - 1];
    const dialog = current.dialog;

    if (event.key === 'Escape') {
        event.preventDefault();
        closeModal(dialog.id);
        return;
    }

    if (event.key !== 'Tab') {
        return;
    }

    const panel = dialog.querySelector('.modal-panel');
    if (!panel) {
        return;
    }
    const items = focusable(panel);
    if (items.length === 0) {
        event.preventDefault();
        panel.focus();
        return;
    }

    const first = items[0];
    const last = items[items.length - 1];
    if (event.shiftKey && (document.activeElement === first || document.activeElement === panel)) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
    }
});

/* -------------------------------------------------------------------------
   Forms
   ------------------------------------------------------------------------- */

export function clearFieldErrors(form) {
    form.querySelectorAll('[data-error-for]').forEach((node) => {
        node.textContent = '';
    });
    form.querySelectorAll('.field.has-error').forEach((field) => {
        field.classList.remove('has-error');
    });
}

export function setFieldError(form, name, message) {
    const output = form.querySelector(`[data-error-for="${name}"]`);
    if (output) {
        output.textContent = message;
        const field = output.closest('.field');
        if (field) {
            field.classList.add('has-error');
        }
    }
}

export function applyErrors(form, errors) {
    clearFieldErrors(form);
    let first = null;
    Object.entries(errors || {}).forEach(([name, message]) => {
        setFieldError(form, name, message);
        if (!first) {
            first = form.querySelector(`[name="${name}"]`);
        }
    });
    if (first && typeof first.focus === 'function') {
        first.focus();
    }
}

/* -------------------------------------------------------------------------
   Formatting
   ------------------------------------------------------------------------- */

export function initials(name) {
    const words = String(name || '')
        .trim()
        .split(/\s+/)
        .filter(Boolean);
    if (words.length === 0) {
        return '?';
    }
    const first = words[0][0] || '';
    const last = words.length > 1 ? words[words.length - 1][0] : '';
    return (first + last).toUpperCase();
}

export function formatPhone(value) {
    const digits = String(value || '').replace(/\D/g, '');
    if (digits.length === 12 && digits.startsWith('255')) {
        return `+255 ${digits.slice(3, 6)} ${digits.slice(6, 9)} ${digits.slice(9)}`;
    }
    return String(value || '').trim();
}

export function whatsappNumber(value) {
    return String(value || '').replace(/\D/g, '');
}

/** Best-effort clipboard copy with a legacy fallback. */
export async function copyText(text) {
    try {
        await navigator.clipboard.writeText(text);
        return true;
    } catch {
        const input = document.createElement('textarea');
        input.value = text;
        input.setAttribute('readonly', '');
        input.style.position = 'fixed';
        input.style.opacity = '0';
        document.body.append(input);
        input.select();
        let copied = false;
        try {
            copied = document.execCommand('copy');
        } catch {
            copied = false;
        }
        input.remove();
        return copied;
    }
}
