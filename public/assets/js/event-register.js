import { applyErrors, clearFieldErrors, readJson, showToast, withBase } from './ui.js';

const data = readJson('page-data');
const event = data.event || {};
const slugInput = document.getElementById('event-slug');
const slug = (slugInput && slugInput.value) || event.slug;

const form = document.getElementById('registration-form');
const status = document.getElementById('reg-status');
const submit = document.getElementById('reg-submit');

function showError(message) {
    if (status) {
        status.textContent = message;
    }
}

function showResult(title, message, number) {
    const modal = document.getElementById('result-modal');
    const titleEl = document.getElementById('result-title');
    const msgEl = document.getElementById('result-message');
    const numEl = document.getElementById('result-number');
    if (titleEl) titleEl.textContent = title;
    if (msgEl) msgEl.textContent = message;
    if (numEl) numEl.textContent = number ? 'Registration number: ' + number : '';
    if (modal) {
        modal.hidden = false;
    }
}

form && form.addEventListener('submit', async (e) => {
    e.preventDefault();
    clearFieldErrors(form);

    if (status) status.textContent = '';

    const formData = new FormData(form);
    const payload = {
        full_name: String(formData.get('full_name') || ''),
        email: String(formData.get('email') || ''),
        phone: String(formData.get('phone') || ''),
        organization: String(formData.get('organization') || ''),
    };

    submit.disabled = true;
    const label = submit.textContent;
    submit.textContent = 'Submitting…';

    try {
        const response = await fetch(withBase(`/api/events/${encodeURIComponent(slug)}/register`), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify(payload),
            credentials: 'same-origin',
        });
        const body = await response.json().catch(() => ({}));

        if (!response.ok) {
            if (body.errors) {
                applyErrors(form, body.errors);
            }
            const message = body.message || 'Registration failed. Please try again.';
            if (body.error === 'not_started') {
                showError('Event Day Has Not Started: ' + message);
            } else if (body.error === 'ended') {
                showError('Event Has Ended: ' + message);
            } else if (body.error === 'already_registered') {
                showError(message);
            } else {
                showError(message);
            }
            submit.disabled = false;
            submit.textContent = label || 'Register & Attend';
            return;
        }

        showResult('Registration complete', body.message || 'Registration and attendance recorded successfully.', body.registration_number);
        form.reset();
        const eventInput = document.getElementById('reg-event');
        const dateInput = document.getElementById('reg-date');
        if (eventInput) eventInput.value = String(event.name || '');
        if (dateInput) dateInput.value = data.registrationDate || '';
        showToast('Registration recorded successfully.');
    } catch {
        showError('Network error. Please try again.');
        submit.disabled = false;
        submit.textContent = label || 'Register & Attend';
    }
});

document.querySelectorAll('[data-modal-close="result-modal"]').forEach((node) => {
    node.addEventListener('click', () => {
        const modal = document.getElementById('result-modal');
        if (modal) modal.hidden = true;
    });
});
