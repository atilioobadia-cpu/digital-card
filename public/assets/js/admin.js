/**
 * Staff admin: sign in, search, create/edit, activate/deactivate, delete,
 * photo upload and CSV import.
 */

import {
    ApiError,
    apiFetch,
    applyErrors,
    clearFieldErrors,
    closeModal,
    copyText,
    formatPhone,
    initials,
    openModal,
    readJson,
    setFieldError,
    showToast,
} from './ui.js';

const data = readJson('admin-data');
const csrf = data.csrf || '';
const branchAddresses = data.branchAddresses || {};

/* -------------------------------------------------------------------------
   Sign in
   ------------------------------------------------------------------------- */

function setupLogin() {
    const form = document.getElementById('login-form');
    const email = document.getElementById('login-email');
    const code = document.getElementById('login-code');
    const error = document.getElementById('login-error');
    const status = document.getElementById('login-status');
    const requestButton = document.getElementById('request-otp-button');
    const verifyButton = document.getElementById('verify-otp-button');
    const otpField = document.getElementById('otp-field');
    if (!form || !email || !requestButton) {
        return;
    }

    let currentCsrf = csrf;

    async function requestOtp() {
        if (error) {
            error.hidden = true;
            error.textContent = '';
        }
        if (status) {
            status.textContent = '';
        }

        requestButton.disabled = true;
        const label = requestButton.textContent;
        requestButton.textContent = 'Sending…';

        try {
            const payload = await apiFetch('/api/secure/otp/request', {
                method: 'POST',
                headers: { 'X-CSRF-Token': currentCsrf },
                body: JSON.stringify({ email: email.value }),
            });

            if (otpField) {
                otpField.hidden = false;
            }
            if (verifyButton) {
                verifyButton.hidden = false;
            }
            if (status) {
                status.textContent = payload.message || 'Code sent. Check your email.';
            }
            if (payload.debug_code && code) {
                code.value = payload.debug_code;
            }
            if (code) {
                code.focus();
            }
        } catch (requestError) {
            if (error) {
                error.textContent = requestError.message;
                error.hidden = false;
            }
            if (requestError.status === 429) {
                requestButton.textContent = 'Try again later';
            } else {
                requestButton.disabled = false;
                requestButton.textContent = label;
            }
            return;
        }

        requestButton.disabled = false;
        requestButton.textContent = label;
    }

    requestButton.addEventListener('click', requestOtp);

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (error) {
            error.hidden = true;
            error.textContent = '';
        }

        if (!code || !code.value) {
            if (error) {
                error.textContent = 'Enter the code sent to your email.';
                error.hidden = false;
            }
            if (code) {
                code.focus();
            }
            return;
        }

        if (verifyButton) {
            verifyButton.disabled = true;
            verifyButton.textContent = 'Verifying…';
        }

        try {
            const payload = await apiFetch('/api/secure/otp/verify', {
                method: 'POST',
                headers: { 'X-CSRF-Token': currentCsrf },
                body: JSON.stringify({ code: code.value }),
            });
            currentCsrf = payload.csrf || currentCsrf;
            window.location.reload();
        } catch (requestError) {
            if (error) {
                error.textContent = requestError.message;
                error.hidden = false;
            }
            if (verifyButton) {
                verifyButton.disabled = false;
                verifyButton.textContent = 'Verify code';
            }
            if (code) {
                code.select();
            }
        }
    });
}

/* -------------------------------------------------------------------------
   Events
   ------------------------------------------------------------------------- */

let editingEventId = null;

async function loadEvents() {
    const tbody = document.getElementById('events-table-body');
    const status = document.getElementById('event-status');
    if (!tbody) return;
    try {
        const payload = await adminFetch('/api/secure/events');
        const events = payload.events || [];
        tbody.innerHTML = '';
        if (events.length === 0) {
            const row = document.createElement('tr');
            const cell = document.createElement('td');
            cell.colSpan = 6;
            cell.className = 'table-empty';
            cell.textContent = 'No events yet.';
            row.append(cell);
            tbody.append(row);
            return;
        }
        events.forEach((event) => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td class="cell-name">${escapeHtml(event.name)}</td>
                <td>${escapeHtml(event.start_date)} to ${escapeHtml(event.end_date)}</td>
                <td>${escapeHtml(event.venue || '—')}</td>
                <td><span class="status-badge ${event.status === 'published' ? 'status-active' : 'status-inactive'}">${escapeHtml(event.status)}</span></td>
                <td>${event.registration_count ?? 0} / ${event.attendance_count ?? 0}</td>
                <td class="cell-actions"></td>
            `;
            const actions = row.querySelector('.cell-actions');
            const editBtn = document.createElement('button');
            editBtn.type = 'button';
            editBtn.className = 'row-action';
            editBtn.textContent = 'Edit';
            editBtn.addEventListener('click', () => openEventModal(event));
            actions.append(editBtn);

            const toggleBtn = document.createElement('button');
            toggleBtn.type = 'button';
            toggleBtn.className = 'row-action';
            toggleBtn.textContent = event.status === 'published' ? 'Unpublish' : 'Publish';
            toggleBtn.addEventListener('click', () => toggleEvent(event.id));
            actions.append(toggleBtn);

            const regsBtn = document.createElement('button');
            regsBtn.type = 'button';
            regsBtn.className = 'row-action';
            regsBtn.textContent = 'Registrations';
            regsBtn.addEventListener('click', () => viewRegistrations(event.id, event.name));
            actions.append(regsBtn);

            const delBtn = document.createElement('button');
            delBtn.type = 'button';
            delBtn.className = 'row-action row-action-danger';
            delBtn.textContent = 'Delete';
            delBtn.addEventListener('click', () => deleteEvent(event.id));
            actions.append(delBtn);

            tbody.append(row);
        });
        if (status) status.textContent = `${events.length} event(s).`;
    } catch (error) {
        handleRequestError(error);
    }
}

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function openEventModal(event = null) {
    const modal = document.getElementById('event-modal');
    const title = document.getElementById('event-modal-title');
    const form = document.getElementById('event-form');
    if (!modal || !form) return;
    clearFieldErrors(form);
    editingEventId = event ? event.id : null;
    if (title) title.textContent = event ? 'Edit Event' : 'Add Event';
    (document.getElementById('event-id')).value = event ? String(event.id) : '';
    (document.getElementById('event-name')).value = event ? event.name : '';
    (document.getElementById('event-status-select')).value = event ? event.status : 'draft';
    (document.getElementById('event-start')).value = event ? event.start_date : '';
    (document.getElementById('event-end')).value = event ? event.end_date : '';
    (document.getElementById('event-venue')).value = event ? (event.venue || '') : '';
    (document.getElementById('event-description')).value = event ? (event.description || '') : '';
    openModal('event-modal');
}

async function saveEvent() {
    const form = document.getElementById('event-form');
    if (!form) return;
    clearFieldErrors(form);
    const id = (document.getElementById('event-id')).value;
    const payload = {
        name: (document.getElementById('event-name')).value.trim(),
        status: (document.getElementById('event-status-select')).value,
        start_date: (document.getElementById('event-start')).value,
        end_date: (document.getElementById('event-end')).value,
        venue: (document.getElementById('event-venue')).value.trim(),
        description: (document.getElementById('event-description')).value.trim(),
    };
    const path = id ? `/api/secure/events/${id}` : '/api/secure/events';
    try {
        await adminFetch(path, { method: 'POST', body: JSON.stringify(payload) });
        closeModal('event-modal');
        showToast(id ? 'Event updated.' : 'Event created.');
        await loadEvents();
    } catch (error) {
        handleRequestError(error);
    }
}

async function toggleEvent(id) {
    try {
        await adminFetch(`/api/secure/events/${id}/toggle`, { method: 'POST' });
        showToast('Event status updated.');
        await loadEvents();
    } catch (error) {
        handleRequestError(error);
    }
}

async function deleteEvent(id) {
    if (!confirm('Delete this event and all its registrations?')) return;
    try {
        await adminFetch(`/api/secure/events/${id}/delete`, { method: 'POST' });
        showToast('Event deleted.');
        await loadEvents();
    } catch (error) {
        handleRequestError(error);
    }
}

async function viewRegistrations(id, name) {
    const title = document.getElementById('event-registrations-title');
    const tbody = document.getElementById('event-registrations-body');
    if (title) title.textContent = `Registrations — ${name}`;
    if (tbody) tbody.innerHTML = '<tr><td colspan="7" class="table-empty">Loading…</td></tr>';
    openModal('event-registrations-modal');
    try {
        const payload = await adminFetch(`/api/secure/events/${id}/registrations`);
        const rows = payload.registrations || [];
        if (tbody) {
            tbody.innerHTML = '';
            if (rows.length === 0) {
                const tr = document.createElement('tr');
                const td = document.createElement('td');
                td.colSpan = 7;
                td.className = 'table-empty';
                td.textContent = 'No registrations yet.';
                tr.append(td);
                tbody.append(tr);
            } else {
                rows.forEach((r) => {
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td>${escapeHtml(r.registration_number)}</td>
                        <td class="cell-name">${escapeHtml(r.full_name)}</td>
                        <td>${escapeHtml(r.email)}</td>
                        <td>${escapeHtml(r.phone)}</td>
                        <td>${escapeHtml(r.organization || '—')}</td>
                        <td>${escapeHtml(r.registration_date)}</td>
                        <td><span class="status-badge status-active">${escapeHtml(r.attendance_status)}</span></td>
                    `;
                    tbody.append(tr);
                });
            }
        }
    } catch (error) {
        handleRequestError(error);
    }
}

/* -------------------------------------------------------------------------
   Admin area
   ------------------------------------------------------------------------- */

function setupAdmin() {
    const tableBody = document.getElementById('staff-table-body');
    const filter = document.getElementById('staff-filter');
    const status = document.getElementById('admin-status');
    const form = document.getElementById('staff-form');
    const formTitle = document.getElementById('staff-modal-title');
    const saveButton = document.getElementById('staff-save-button');
    const photoInput = document.getElementById('staff-photo');
    const previewImage = document.getElementById('photo-preview-image');
    const previewInitials = document.getElementById('photo-preview-initials');

    if (!tableBody || !form) {
        return;
    }

    const state = {
        staff: [],
        filter: '',
        photoObjectUrl: null,
        deleteId: null,
        importToken: null,
    };

    const elements = {
        name: document.getElementById('staff-name'),
        title: document.getElementById('staff-title'),
        branch: document.getElementById('staff-branch'),
        phone: document.getElementById('staff-phone'),
        whatsapp: document.getElementById('staff-whatsapp'),
        email: document.getElementById('staff-email'),
        linkedin: document.getElementById('staff-linkedin'),
        website: document.getElementById('staff-website'),
        address: document.getElementById('staff-address'),
        active: document.getElementById('staff-active'),
        id: document.getElementById('staff-id'),
    };

    function setStatus(message) {
        if (status) {
            status.textContent = message;
        }
    }

    function handleRequestError(error) {
        if (error instanceof ApiError && error.status === 401) {
            showToast('Your session expired. Sign in again.');
            window.setTimeout(() => window.location.reload(), 1400);
            return;
        }
        showToast(error.message || 'Something went wrong. Please try again.');
    }

    async function adminFetch(path, options = {}) {
        const method = (options.method || 'GET').toUpperCase();
        const headers = new Headers(options.headers || {});
        if (method !== 'GET') {
            headers.set('X-CSRF-Token', csrf);
        }
        try {
            return await apiFetch(path, { ...options, headers });
        } catch (error) {
            if (error instanceof ApiError && error.status === 401) {
                handleRequestError(error);
            }
            throw error;
        }
    }

    /* ----- Staff table --------------------------------------------------- */

    let loadSequence = 0;

    async function loadStaff() {
        const current = ++loadSequence;
        setStatus('Loading staff…');
        tableBody.setAttribute('aria-busy', 'true');

        try {
            const payload = await adminFetch(
                `/api/secure/staff?q=${encodeURIComponent(state.filter)}`
            );
            if (current !== loadSequence) {
                return;
            }
            state.staff = Array.isArray(payload?.staff) ? payload.staff : [];
            renderRows();
            if (state.staff.length === 0) {
                setStatus(state.filter ? 'No staff match this search.' : 'No staff yet.');
            } else {
                setStatus(
                    state.filter
                        ? `${state.staff.length} ${state.staff.length === 1 ? 'match' : 'matches'}.`
                        : `${state.staff.length} staff member${state.staff.length === 1 ? '' : 's'}.`
                );
            }
        } catch (error) {
            if (current === loadSequence) {
                setStatus(error.message || 'Could not load staff.');
            }
        } finally {
            if (current === loadSequence) {
                tableBody.removeAttribute('aria-busy');
            }
        }
    }

    function avatar(staff) {
        const wrap = document.createElement('span');
        wrap.className = 'table-avatar';
        wrap.setAttribute('aria-hidden', 'true');

        if (staff.photoUrl) {
            const image = document.createElement('img');
            image.src = staff.photoUrl;
            image.alt = '';
            image.loading = 'lazy';
            image.addEventListener(
                'error',
                () => {
                    image.remove();
                    wrap.textContent = initials(staff.name);
                },
                { once: true }
            );
            wrap.append(image);
        } else {
            wrap.textContent = initials(staff.name);
        }
        return wrap;
    }

    function actionButton(action, label, staff, danger = false) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = `row-action${danger ? ' row-action-danger' : ''}`;
        button.dataset.action = action;
        button.dataset.id = String(staff.id);
        button.textContent = label;
        return button;
    }

    function renderRows() {
        tableBody.replaceChildren();

        if (state.staff.length === 0) {
            const row = document.createElement('tr');
            const cell = document.createElement('td');
            cell.colSpan = 6;
            cell.className = 'table-empty';
            cell.textContent = state.filter
                ? 'No staff match this search.'
                : 'No staff yet. Use Add Staff to create the first one.';
            row.append(cell);
            tableBody.append(row);
            return;
        }

        state.staff.forEach((staff) => {
            const row = document.createElement('tr');
            row.dataset.id = String(staff.id);

            const nameCell = document.createElement('td');
            nameCell.className = 'cell-name';
            nameCell.dataset.label = 'Name';
            nameCell.append(avatar(staff), document.createTextNode(staff.name));

            const titleCell = document.createElement('td');
            titleCell.dataset.label = 'Title';
            titleCell.textContent = staff.title || '—';

            const branchCell = document.createElement('td');
            branchCell.dataset.label = 'Branch';
            branchCell.textContent = staff.branch || '—';

            const phoneCell = document.createElement('td');
            phoneCell.dataset.label = 'Phone';
            phoneCell.textContent = staff.phone ? formatPhone(staff.phone) : '—';

            const statusCell = document.createElement('td');
            statusCell.dataset.label = 'Status';
            const badge = document.createElement('span');
            badge.className = `status-badge ${staff.active ? 'status-active' : 'status-inactive'}`;
            badge.textContent = staff.active ? 'Active' : 'Inactive';
            statusCell.append(badge);

            const actionsCell = document.createElement('td');
            actionsCell.dataset.label = 'Actions';
            const actions = document.createElement('div');
            actions.className = 'row-actions';
            actions.append(
                actionButton('edit', 'Edit', staff),
                actionButton('toggle', staff.active ? 'Deactivate' : 'Activate', staff),
                actionButton('copy', 'Copy link', staff),
                actionButton('delete', 'Delete', staff, true)
            );
            actionsCell.append(actions);

            row.append(nameCell, titleCell, branchCell, phoneCell, statusCell, actionsCell);
            tableBody.append(row);
        });
    }

    tableBody.addEventListener('click', async (event) => {
        const button = event.target instanceof Element ? event.target.closest('[data-action]') : null;
        if (!button) {
            return;
        }
        const staff = state.staff.find((entry) => entry.id === Number(button.dataset.id));
        if (!staff) {
            return;
        }

        if (button.dataset.action === 'edit') {
            openStaffForm(staff);
            return;
        }

        if (button.dataset.action === 'copy') {
            const copied = await copyText(staff.cardUrl);
            showToast(copied ? 'Card link copied.' : 'Could not copy the link.');
            return;
        }

        if (button.dataset.action === 'delete') {
            state.deleteId = staff.id;
            const message = document.getElementById('confirm-message');
            if (message) {
                message.textContent = `Delete ${staff.name}? The staff record and photo will be removed. This cannot be undone.`;
            }
            openModal('confirm-modal');
            return;
        }

        if (button.dataset.action === 'toggle') {
            button.disabled = true;
            try {
                const payload = await adminFetch(`/api/secure/staff/${staff.id}/toggle`, {
                    method: 'POST',
                });
                const index = state.staff.findIndex((entry) => entry.id === staff.id);
                if (index !== -1 && payload?.staff) {
                    state.staff[index] = payload.staff;
                }
                renderRows();
                showToast(payload?.staff?.active ? 'Staff member activated.' : 'Staff member deactivated.');
            } catch (error) {
                handleRequestError(error);
                button.disabled = false;
            }
        }
    });

    /* ----- Add / edit ---------------------------------------------------- */

    function revokePhotoPreview() {
        if (state.photoObjectUrl) {
            URL.revokeObjectURL(state.photoObjectUrl);
            state.photoObjectUrl = null;
        }
    }

    function setPreview(url, name) {
        const hasImage = Boolean(url);
        if (previewImage) {
            previewImage.hidden = !hasImage;
            if (hasImage) {
                previewImage.src = url;
            } else {
                previewImage.removeAttribute('src');
            }
        }
        if (previewInitials) {
            previewInitials.textContent = initials(name || elements.name?.value || '');
        }
    }

    function defaultAddress(branch) {
        return branchAddresses[branch] || 'Tanzania';
    }

    function openStaffForm(staff = null) {
        clearFieldErrors(form);
        revokePhotoPreview();
        form.reset();
        state.photoObjectUrl = null;

        elements.id.value = staff ? String(staff.id) : '';
        elements.name.value = staff?.name || '';
        elements.title.value = staff?.title || '';
        elements.branch.value = staff?.branch || data.branches?.[0] || 'Other';
        elements.phone.value = staff?.phone || '';
        elements.whatsapp.value = staff?.whatsapp || '';
        elements.email.value = staff?.email || '';
        elements.linkedin.value = staff?.linkedin || '';
        elements.website.value = staff?.website || data.companyWebsite || '';
        elements.address.value = staff?.address || defaultAddress(elements.branch.value);
        elements.active.checked = staff ? Boolean(staff.active) : true;

        formTitle.textContent = staff ? 'Edit staff' : 'Add Staff';
        saveButton.textContent = staff ? 'Save changes' : 'Save Staff';
        setPreview(staff?.photoUrl || null, staff?.name || '');

        openModal('staff-modal');
        window.requestAnimationFrame(() => elements.name.focus());
    }

    document.getElementById('add-staff-button')?.addEventListener('click', () => openStaffForm());

    elements.branch.addEventListener('change', () => {
        const current = elements.address.value.trim();
        const known = Object.values(branchAddresses).includes(current);
        if (current === '' || known) {
            elements.address.value = defaultAddress(elements.branch.value);
        }
    });

    elements.name.addEventListener('input', () => {
        if (!previewImage || previewImage.hidden) {
            setPreview(null, elements.name.value);
        }
    });

    photoInput?.addEventListener('change', () => {
        clearFieldErrors(form);
        const file = photoInput.files && photoInput.files[0];
        if (!file) {
            revokePhotoPreview();
            setPreview(null, elements.name.value);
            return;
        }

        const allowed = ['image/jpeg', 'image/png', 'image/webp'];
        if (file.type && !allowed.includes(file.type)) {
            setFieldError(form, 'photo', 'Choose a JPG, PNG or WebP image.');
            photoInput.value = '';
            return;
        }
        if (file.size > 2 * 1024 * 1024) {
            setFieldError(form, 'photo', 'Photo must be 2 MB or smaller.');
            photoInput.value = '';
            return;
        }

        revokePhotoPreview();
        state.photoObjectUrl = URL.createObjectURL(file);
        setPreview(state.photoObjectUrl, elements.name.value);
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearFieldErrors(form);

        if (!elements.name.value.trim()) {
            setFieldError(form, 'name', 'Full name is required.');
            elements.name.focus();
            return;
        }
        if (!elements.phone.value.trim()) {
            setFieldError(form, 'phone', 'Phone number is required.');
            elements.phone.focus();
            return;
        }

        const formData = new FormData(form);
        formData.set('active', elements.active.checked ? '1' : '0');
        const photoFile = photoInput?.files && photoInput.files[0];
        if (!photoFile || photoFile.size === 0) {
            formData.delete('photo');
        }

        const id = elements.id.value;
        const path = id ? `/api/secure/staff/${id}` : '/api/secure/staff';
        const label = saveButton.textContent;
        saveButton.disabled = true;
        saveButton.textContent = 'Saving…';

        try {
            const payload = await adminFetch(path, { method: 'POST', body: formData });
            closeModal('staff-modal');
            showToast(id ? 'Staff member updated.' : 'Staff member added.');
            if (payload?.staff) {
                await loadStaff();
            }
        } catch (error) {
            if (error instanceof ApiError && error.payload?.errors) {
                applyErrors(form, error.payload.errors);
            } else {
                handleRequestError(error);
            }
        } finally {
            saveButton.disabled = false;
            saveButton.textContent = label;
        }
    });

    /* ----- Delete -------------------------------------------------------- */

    document.getElementById('confirm-cancel')?.addEventListener('click', () => closeModal('confirm-modal'));

    document.getElementById('confirm-action')?.addEventListener('click', async (event) => {
        const button = event.currentTarget;
        if (!state.deleteId) {
            return;
        }
        button.disabled = true;
        const label = button.textContent;
        button.textContent = 'Deleting…';

        try {
            await adminFetch(`/api/secure/staff/${state.deleteId}/delete`, { method: 'POST' });
            state.deleteId = null;
            closeModal('confirm-modal');
            showToast('Staff member deleted.');
            await loadStaff();
        } catch (error) {
            handleRequestError(error);
        } finally {
            button.disabled = false;
            button.textContent = label;
        }
    });

    /* ----- CSV import ---------------------------------------------------- */

    const importModalButton = document.getElementById('import-button');
    const importFile = document.getElementById('import-file');
    const importError = document.getElementById('import-error');
    const importPreview = document.getElementById('import-preview');
    const importResult = document.getElementById('import-result');
    const importSummary = document.getElementById('import-summary');
    const importBody = document.getElementById('import-preview-body');
    const previewButton = document.getElementById('import-preview-button');
    const commitButton = document.getElementById('import-commit-button');

    function resetImport() {
        state.importToken = null;
        if (importFile) {
            importFile.value = '';
        }
        if (importError) {
            importError.hidden = true;
            importError.textContent = '';
        }
        if (importPreview) {
            importPreview.hidden = true;
        }
        if (importResult) {
            importResult.hidden = true;
            importResult.textContent = '';
        }
        if (importBody) {
            importBody.replaceChildren();
        }
        if (commitButton) {
            commitButton.hidden = true;
            commitButton.disabled = false;
        }
        if (previewButton) {
            previewButton.disabled = false;
        }
    }

    importModalButton?.addEventListener('click', () => {
        resetImport();
        openModal('import-modal');
    });

    function statusLabel(statusValue) {
        if (statusValue === 'ok') {
            return 'Ready';
        }
        if (statusValue === 'duplicate') {
            return 'Duplicate';
        }
        return 'Error';
    }

    previewButton?.addEventListener('click', async () => {
        const file = importFile?.files && importFile.files[0];
        if (importError) {
            importError.hidden = true;
        }
        if (!file) {
            if (importError) {
                importError.textContent = 'Choose a CSV file to import.';
                importError.hidden = false;
            }
            return;
        }

        const formData = new FormData();
        formData.append('csv', file);

        previewButton.disabled = true;
        previewButton.textContent = 'Checking…';
        if (commitButton) {
            commitButton.hidden = true;
        }

        try {
            const payload = await adminFetch('/api/secure/import/preview', {
                method: 'POST',
                body: formData,
            });
            state.importToken = payload?.token || null;

            const summary = payload?.summary || {};
            if (importSummary) {
                importSummary.textContent = `${summary.valid || 0} ready · ${summary.duplicates || 0} duplicate${summary.duplicates === 1 ? '' : 's'} · ${summary.errors || 0} error${summary.errors === 1 ? '' : 's'}`;
            }
            if (importBody) {
                importBody.replaceChildren();
                (payload?.rows || []).forEach((row) => {
                    const tr = document.createElement('tr');

                    const rowCell = document.createElement('td');
                    rowCell.textContent = String(row.row);

                    const nameCell = document.createElement('td');
                    nameCell.textContent = row.name || '—';

                    const phoneCell = document.createElement('td');
                    phoneCell.textContent = row.phone ? formatPhone(row.phone) : '—';

                    const statusCell = document.createElement('td');
                    const badge = document.createElement('span');
                    badge.className = `import-status import-status-${row.status}`;
                    badge.textContent = statusLabel(row.status);
                    statusCell.append(badge);
                    if (Array.isArray(row.errors) && row.errors.length > 0) {
                        const detail = document.createElement('span');
                        detail.className = 'import-error-text';
                        detail.textContent = row.errors.join(' ');
                        statusCell.append(detail);
                    }

                    tr.append(rowCell, nameCell, phoneCell, statusCell);
                    importBody.append(tr);
                });
            }

            if (importPreview) {
                importPreview.hidden = false;
            }
            if (commitButton) {
                commitButton.hidden = !(summary.valid > 0);
            }
        } catch (error) {
            if (importError && error instanceof ApiError) {
                importError.textContent = error.message;
                importError.hidden = false;
            } else {
                handleRequestError(error);
            }
        } finally {
            previewButton.disabled = false;
            previewButton.textContent = 'Preview';
        }
    });

    commitButton?.addEventListener('click', async () => {
        if (!state.importToken) {
            return;
        }
        commitButton.disabled = true;
        commitButton.textContent = 'Importing…';

        try {
            const payload = await adminFetch('/api/secure/import/commit', {
                method: 'POST',
                body: JSON.stringify({ token: state.importToken }),
            });
            state.importToken = null;
            commitButton.hidden = true;

            const summary = payload?.summary || {};
            if (importResult) {
                const parts = [
                    `Imported ${summary.created || 0} staff member${summary.created === 1 ? '' : 's'}.`,
                    `${summary.skipped || 0} duplicate${summary.skipped === 1 ? '' : 's'} skipped.`,
                ];
                if (Array.isArray(summary.errors) && summary.errors.length > 0) {
                    parts.push(`${summary.errors.length} row${summary.errors.length === 1 ? '' : 's'} could not be imported.`);
                }
                importResult.textContent = parts.join(' ');
                importResult.hidden = false;
            }

            await loadStaff();
        } catch (error) {
            handleRequestError(error);
            commitButton.disabled = false;
            commitButton.textContent = 'Import valid rows';
        }
    });

    /* ----- Toolbar and sign out ----------------------------------------- */

    let filterTimer = null;
    filter?.addEventListener('input', () => {
        window.clearTimeout(filterTimer);
        filterTimer = window.setTimeout(() => {
            state.filter = filter.value.trim();
            loadStaff();
        }, 220);
    });

    document.getElementById('logout-button')?.addEventListener('click', async (event) => {
        const button = event.currentTarget;
        button.disabled = true;
        try {
            await adminFetch('/api/secure/logout', { method: 'POST' });
            window.location.assign(`${data.basePath || ''}/secure`);
        } catch (error) {
            handleRequestError(error);
            button.disabled = false;
        }
    });

    window.addEventListener('beforeunload', revokePhotoPreview);

    loadStaff();
    loadEvents();

    document.getElementById('add-event-button')?.addEventListener('click', () => openEventModal());
    document.getElementById('event-save-button')?.addEventListener('click', saveEvent);
}

if (data.authenticated) {
    setupAdmin();
} else {
    setupLogin();
}
