/**
 * Public staff directory: debounced search, keyboard navigation and the
 * "Not Registered" dialog.
 */

import { apiFetch, initials, openModal, readJson, withBase } from './ui.js';
import './pwa.js';

const data = readJson('page-data');
const input = document.getElementById('staff-search');
const status = document.getElementById('search-status');
const list = document.getElementById('search-results');

let results = [];
let activeIndex = -1;
let timer = null;
let controller = null;
let sequence = 0;
let lastQuery = '';

function setStatus(message) {
    if (status) {
        status.textContent = message;
    }
}

function closeResults() {
    if (!list) {
        return;
    }
    list.hidden = true;
    list.replaceChildren();
    input?.setAttribute('aria-expanded', 'false');
    input?.removeAttribute('aria-activedescendant');
    results = [];
    activeIndex = -1;
}

function openResults() {
    if (!list || results.length === 0) {
        return;
    }
    list.hidden = false;
    input?.setAttribute('aria-expanded', 'true');
}

function setActive(index) {
    if (results.length === 0) {
        return;
    }
    activeIndex = (index + results.length) % results.length;
    const options = Array.from(list.querySelectorAll('[role="option"]'));
    options.forEach((option, optionIndex) => {
        option.setAttribute('aria-selected', optionIndex === activeIndex ? 'true' : 'false');
    });
    const active = options[activeIndex];
    if (active) {
        input?.setAttribute('aria-activedescendant', active.id);
        active.scrollIntoView({ block: 'nearest' });
    }
}

function avatar(staff) {
    const node = document.createElement('span');
    node.className = 'avatar';
    node.setAttribute('aria-hidden', 'true');

    if (staff.photo) {
        const image = document.createElement('img');
        image.src = staff.photo;
        image.alt = '';
        image.loading = 'lazy';
        image.addEventListener(
            'error',
            () => {
                image.remove();
                node.textContent = initials(staff.name);
            },
            { once: true }
        );
        node.append(image);
    } else {
        node.textContent = initials(staff.name);
    }
    return node;
}

function render(staffList) {
    if (!list) {
        return;
    }
    results = staffList;
    activeIndex = -1;
    list.replaceChildren();

    staffList.forEach((staff, index) => {
        const option = document.createElement('li');
        option.className = 'search-result';
        option.id = `search-result-${index}`;
        option.setAttribute('role', 'option');
        option.setAttribute('aria-selected', 'false');
        option.dataset.slug = staff.slug;

        const text = document.createElement('span');
        text.className = 'result-text';
        const name = document.createElement('span');
        name.className = 'result-name';
        name.textContent = staff.name;
        text.append(name);
        if (staff.title) {
            const title = document.createElement('span');
            title.className = 'result-title';
            title.textContent = staff.title;
            text.append(title);
        }

        option.append(avatar(staff), text);
        option.addEventListener('click', () => go(staff.slug));
        option.addEventListener('mouseenter', () => setActive(index));
        list.append(option);
    });

    if (staffList.length > 0) {
        openResults();
    } else {
        closeResults();
    }
}

function go(slug) {
    window.location.assign(withBase(`/c/${encodeURIComponent(slug)}`));
}

async function search(rawQuery) {
    const query = rawQuery.trim();
    lastQuery = query;

    if (query.length < 2) {
        window.clearTimeout(timer);
        controller?.abort();
        closeResults();
        setStatus(query === '' ? '' : 'Type at least 2 letters to search.');
        return;
    }

    controller?.abort();
    controller = new AbortController();
    const current = ++sequence;

    setStatus('Searching…');

    try {
        const payload = await apiFetch(`/api/search?q=${encodeURIComponent(query)}`, {
            signal: controller.signal,
        });
        if (current !== sequence) {
            return;
        }

        const staffList = Array.isArray(payload?.results) ? payload.results : [];
        render(staffList);
        if (staffList.length === 0) {
            setStatus(`No staff found for “${query}”.`);
        } else {
            setStatus(`${staffList.length} ${staffList.length === 1 ? 'person' : 'people'} found.`);
        }
    } catch (error) {
        if (error?.name === 'AbortError') {
            return;
        }
        if (current !== sequence) {
            return;
        }
        closeResults();
        setStatus('Search is unavailable. Please try again.');
    }
}

if (input && list) {
    input.addEventListener('input', () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(() => search(input.value), 220);
    });

    input.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            if (list.hidden) {
                openResults();
                setActive(0);
            } else {
                setActive(activeIndex + 1);
            }
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            if (!list.hidden) {
                setActive(activeIndex - 1);
            }
        } else if (event.key === 'Enter') {
            event.preventDefault();
            window.clearTimeout(timer);
            if (results.length > 0) {
                const target = results[activeIndex >= 0 ? activeIndex : 0];
                go(target.slug);
            } else if (lastQuery.trim().length >= 2) {
                openModal('not-registered-modal');
            }
        } else if (event.key === 'Escape') {
            closeResults();
            setStatus('');
        } else if (event.key === 'Tab') {
            closeResults();
        }
    });

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }
        if (!event.target.closest('.directory')) {
            closeResults();
        }
    });
}

if (data.notRegistered) {
    window.addEventListener('load', () => openModal('not-registered-modal'));
}
