/**
 * Business card renderer shared by the directory and the public card page.
 * All staff-provided values are inserted with textContent, never innerHTML.
 */

import { copyText, formatPhone, initials, showToast, whatsappNumber, withBase } from './ui.js';

const SVG_NS = 'http://www.w3.org/2000/svg';

const ICONS = {
    phone: '<path d="M6.6 3.8h2.7l1.4 3.4-1.8 1.3a12.3 12.3 0 0 0 5.7 5.7l1.3-1.8 3.4 1.4v2.7a2 2 0 0 1-2.2 2A16.5 16.5 0 0 1 4.6 6a2 2 0 0 1 2-2.2Z"/>',
    whatsapp: '<path d="M20 11.6A8 8 0 0 1 8.2 18.5L4 20l1.5-4.1A8 8 0 1 1 20 11.6Z"/><path d="M9.2 8.3c.3-.6.6-.6.9-.6h.7c.2 0 .5 0 .7.5l.9 2c.1.2.1.4 0 .6l-.5.7c-.2.2-.2.4-.1.6a6.2 6.2 0 0 0 2.9 2.5c.3.1.5 0 .6-.1l.7-.8c.2-.2.4-.2.6-.1l2 .9c.3.1.4.2.5.4a2 2 0 0 1-.3 1.7c-.3.4-.9.9-1.9.9-.8 0-2.6-.3-4.7-2.2a9.8 9.8 0 0 1-2.9-4.9c-.2-1.2.2-2 .5-2.4Z"/>',
    mail: '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/>',
    linkedin: '<rect x="3" y="3" width="18" height="18" rx="3"/><path d="M8 10v7M8 7v.01M12 17v-4a2 2 0 0 1 4 0v4"/>',
    globe: '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.6 3.8 5.8 3.8 9s-1.3 6.4-3.8 9c-2.5-2.6-3.8-5.8-3.8-9S9.5 5.6 12 3Z"/>',
    pin: '<path d="M12 21s7-6.1 7-11a7 7 0 1 0-14 0c0 4.9 7 11 7 11Z"/><circle cx="12" cy="10" r="2.6"/>',
    share: '<circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/><path d="m8.2 10.8 7.6-4.3M8.2 13.2l7.6 4.3"/>',
    download: '<path d="M12 4v10M8 10l4 4 4-4"/><path d="M5 19h14"/>',
    link: '<path d="M10 13a5 5 0 0 0 7 0l2-2a5 5 0 0 0-7-7l-1 1"/><path d="M14 11a5 5 0 0 0-7 0l-2 2a5 5 0 0 0 7 7l1-1"/>',
};

function icon(name) {
    const svg = document.createElementNS(SVG_NS, 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('class', 'detail-icon');
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('focusable', 'false');
    svg.innerHTML = ICONS[name] || '';
    return svg;
}

function h(tag, attrs = {}, ...children) {
    const node = document.createElement(tag);
    Object.entries(attrs || {}).forEach(([key, value]) => {
        if (value === null || value === undefined || value === false) {
            return;
        }
        if (key === 'class') {
            node.className = value;
        } else if (key === 'text') {
            node.textContent = value;
        } else if (key === 'dataset') {
            Object.assign(node.dataset, value);
        } else if (key.startsWith('on') && typeof value === 'function') {
            node.addEventListener(key.slice(2).toLowerCase(), value);
        } else if (value === true) {
            node.setAttribute(key, '');
        } else {
            node.setAttribute(key, String(value));
        }
    });

    children.flat(Infinity).forEach((child) => {
        if (child === null || child === undefined || child === false) {
            return;
        }
        node.append(child instanceof Node ? child : document.createTextNode(String(child)));
    });

    return node;
}

function detailRow(iconName, label, value, href, external = false) {
    const content = h(
        'span',
        { class: 'detail-text' },
        h('span', { class: 'detail-label', text: label }),
        h('span', { class: 'detail-value', text: value })
    );

    if (!href) {
        return h('div', { class: 'detail-row' }, icon(iconName), content);
    }

    const attrs = { class: 'detail-row', href };
    if (external) {
        attrs.target = '_blank';
        attrs.rel = 'noopener noreferrer';
    }
    return h('a', attrs, icon(iconName), content);
}

function prettyUrl(url) {
    try {
        const parsed = new URL(url);
        const path = parsed.pathname === '/' ? '' : parsed.pathname.replace(/\/$/, '');
        return (parsed.hostname.replace(/^www\./, '') + path + parsed.search).replace(/\/$/, '');
    } catch {
        return url;
    }
}

function initialsNode(name, className = 'card-photo') {
    return h('div', {
        class: className === 'card-photo' ? 'card-initials' : className,
        'aria-hidden': 'true',
        text: initials(name),
    });
}

function drawQr(canvas, text) {
    if (typeof window.qrcode !== 'function') {
        return false;
    }

    try {
        const qr = window.qrcode(0, 'M');
        qr.addData(text, 'Byte');
        qr.make();

        const context = canvas.getContext('2d');
        if (!context) {
            return false;
        }

        const size = canvas.width;
        const count = qr.getModuleCount();
        const quiet = 4;
        const total = count + quiet * 2;
        const scale = Math.max(1, Math.floor(size / total));
        const drawn = total * scale;
        const offset = Math.floor((size - drawn) / 2);

        context.fillStyle = '#FFFFFF';
        context.fillRect(0, 0, size, size);
        context.fillStyle = '#0F3D2E';

        for (let row = 0; row < count; row++) {
            for (let column = 0; column < count; column++) {
                if (qr.isDark(row, column)) {
                    context.fillRect(
                        offset + (column + quiet) * scale,
                        offset + (row + quiet) * scale,
                        scale,
                        scale
                    );
                }
            }
        }
        return true;
    } catch {
        return false;
    }
}

/**
 * Render a business card into a container.
 *
 * @param {HTMLElement} container
 * @param {object} staff public card payload
 * @param {{heading?: 'h1'|'h2'}} options
 */
export function renderCard(container, staff, options = {}) {
    const heading = options.heading || 'h1';
    const company = staff.company || 'Alpha Associates Tanzania Limited';
    const shareText = [staff.name, staff.title, company].filter(Boolean).join(' · ');

    const media = staff.photo
        ? h('img', {
              class: 'card-photo',
              src: staff.photo,
              alt: `Portrait of ${staff.name}`,
              width: 96,
              height: 96,
              loading: 'eager',
              decoding: 'async',
          })
        : initialsNode(staff.name);

    if (staff.photo) {
        media.addEventListener(
            'error',
            () => {
                media.replaceWith(initialsNode(staff.name));
            },
            { once: true }
        );
    }

    const headerChildren = [
        media,
        h(heading, { class: 'card-name', text: staff.name }),
    ];
    if (staff.title) {
        headerChildren.push(h('p', { class: 'card-title', text: staff.title }));
    }
    if (company) {
        headerChildren.push(h('p', { class: 'card-company', text: company }));
    }
    if (staff.branch) {
        headerChildren.push(h('p', { class: 'card-branch', text: staff.branch }));
    }

    const details = h('div', { class: 'details', role: 'list' });
    const rows = [];

    if (staff.phone) {
        rows.push(
            detailRow('phone', 'Phone', formatPhone(staff.phone), `tel:${staff.phone.replace(/\s+/g, '')}`)
        );
    }
    if (staff.whatsapp) {
        rows.push(
            detailRow(
                'whatsapp',
                'WhatsApp',
                formatPhone(staff.whatsapp),
                `https://wa.me/${whatsappNumber(staff.whatsapp)}`,
                true
            )
        );
    }
    if (staff.email) {
        rows.push(detailRow('mail', 'Email', staff.email, `mailto:${staff.email}`));
    }
    if (staff.linkedin) {
        rows.push(detailRow('linkedin', 'LinkedIn', prettyUrl(staff.linkedin), staff.linkedin, true));
    }
    if (staff.website) {
        rows.push(detailRow('globe', 'Website', prettyUrl(staff.website), staff.website, true));
    }
    if (staff.address) {
        rows.push(detailRow('pin', 'Office', staff.address, null));
    }
    rows.forEach((row) => details.append(row));

    const cardUrl = staff.cardUrl || window.location.href;
    const vcardUrl = withBase(`/api/vcard/${encodeURIComponent(staff.slug)}`);
    const qrUrl = withBase(`/api/qr/${encodeURIComponent(staff.slug)}.png?download=1`);

    const shareButton = h(
        'button',
        { class: 'btn btn-outline', type: 'button' },
        icon('share'),
        'Share'
    );

    shareButton.addEventListener('click', async () => {
        if (navigator.share) {
            try {
                await navigator.share({ title: staff.name, text: shareText, url: cardUrl });
                return;
            } catch (error) {
                if (error && error.name === 'AbortError') {
                    return;
                }
            }
        }
        const copied = await copyText(cardUrl);
        showToast(copied ? 'Link copied.' : 'Could not copy the link.');
    });

    const copyButton = h(
        'button',
        { class: 'share-button', type: 'button' },
        icon('link'),
        'Copy link'
    );
    copyButton.addEventListener('click', async () => {
        const copied = await copyText(cardUrl);
        showToast(copied ? 'Link copied.' : 'Could not copy the link.');
    });

    const canvas = h('canvas', {
        class: 'qr-canvas',
        width: 360,
        height: 360,
        role: 'img',
        'aria-label': `QR code that opens the business card for ${staff.name}`,
    });
    const qrNote = h('p', { class: 'qr-caption', text: 'Scan to open this card' });
    const qrSection = h(
        'div',
        { class: 'qr-section' },
        canvas,
        qrNote,
        h(
            'a',
            { class: 'link-button', href: qrUrl, download: '', type: 'image/png' },
            icon('download'),
            'Download QR code'
        )
    );

    if (!drawQr(canvas, cardUrl)) {
        canvas.remove();
        qrNote.remove();
    }

    const body = h(
        'div',
        { class: 'card-body' },
        rows.length ? details : null,
        h(
            'div',
            { class: 'btn-row' },
            staff.phone
                ? h(
                      'a',
                      { class: 'btn btn-primary', href: `tel:${staff.phone.replace(/\\s+/g, '')}` },
                      icon('phone'),
                      'Call'
                  )
                : null,
            shareButton
        ),
        qrSection,
        h('div', { class: 'share-row' }, copyButton)
    );

    const card = h(
        'article',
        { class: 'business-card', 'aria-label': `Business card for ${staff.name}` },
        h('div', { class: 'card-header' }, headerChildren),
        body
    );

    container.replaceChildren(card);
    window.requestAnimationFrame(() => card.classList.add('is-visible'));
    return card;
}
