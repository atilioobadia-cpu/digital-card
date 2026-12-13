<?php require __DIR__ . '/partials/head.php'; ?>

<?php if (!$authenticated): ?>
    <main class="page page-login">
        <div class="login-card">
            <img class="brand-logo" src="<?= e(asset('logo.png')) ?>" alt="Alpha Associates Tanzania Limited" width="148" height="28">
            <h1 class="login-title">Staff admin</h1>
            <p class="login-sub">Sign in to manage staff business cards.</p>
            <form id="login-form" class="login-form" novalidate>
                <div class="field">
                    <label for="login-email">Admin email</label>
                    <input id="login-email" name="email" type="email" value="<?= e($adminEmail ?? 'atilioobadia@gmail.com') ?>" autocomplete="email" required>
                </div>
                <button class="btn btn-primary btn-block" type="button" id="request-otp-button">Send code</button>
                <div class="field" id="otp-field" hidden>
                    <label for="login-code">One-time code</label>
                    <input id="login-code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}">
                    <p class="field-error" id="login-error" role="alert" hidden></p>
                </div>
                <button class="btn btn-primary btn-block" type="submit" id="verify-otp-button" hidden>Verify code</button>
                <p class="search-status" id="login-status" role="status" aria-live="polite"></p>
            </form>
        </div>
    </main>
<?php else: ?>
    <header class="admin-bar">
        <div class="admin-brand">
            <img class="brand-logo brand-logo-small" src="<?= e(asset('logo.png')) ?>" alt="Alpha Associates Tanzania Limited" width="96" height="18">
            <span class="admin-brand-text">Staff admin</span>
        </div>
        <div class="admin-bar-actions">
            <a class="btn btn-outline btn-small" href="<?= e(app_url('/')) ?>">View directory</a>
            <button class="btn btn-outline btn-small" type="button" id="logout-button">Log out</button>
        </div>
    </header>

    <main class="admin-main">
        <div class="admin-toolbar">
            <div class="search-box search-box-small">
                <svg class="search-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false">
                    <circle cx="11" cy="11" r="7"></circle>
                    <path d="m20 20-3.2-3.2"></path>
                </svg>
                <input
                    id="staff-filter"
                    class="search-input"
                    type="search"
                    placeholder="Search staff"
                    aria-label="Search staff"
                    autocomplete="off"
                    spellcheck="false"
                    maxlength="120">
            </div>
            <div class="admin-toolbar-actions">
                <button class="btn btn-outline" type="button" id="import-button">Import CSV</button>
                <button class="btn btn-primary" type="button" id="add-staff-button">Add Staff</button>
            </div>
        </div>

        <p class="search-status" id="admin-status" role="status" aria-live="polite"></p>

        <div class="table-wrap">
            <table class="staff-table">
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Title</th>
                        <th scope="col">Branch</th>
                        <th scope="col">Phone</th>
                        <th scope="col">Status</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody id="staff-table-body"></tbody>
            </table>
        </div>
    </main>

    <main class="admin-main">
        <div class="admin-toolbar">
            <h2 class="page-title" style="font-size:20px;margin:0;">Events</h2>
            <div class="admin-toolbar-actions">
                <button class="btn btn-primary" type="button" id="add-event-button">Add Event</button>
            </div>
        </div>
        <p class="search-status" id="event-status" role="status" aria-live="polite"></p>
        <div class="table-wrap">
            <table class="staff-table">
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Dates</th>
                        <th scope="col">Venue</th>
                        <th scope="col">Status</th>
                        <th scope="col">Registrations</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody id="events-table-body"></tbody>
            </table>
        </div>
    </main>

    <div class="modal" id="event-modal" hidden>
        <div class="modal-backdrop" data-modal-close="event-modal"></div>
        <div class="modal-panel modal-wide" role="dialog" aria-modal="true" aria-labelledby="event-modal-title" tabindex="-1">
            <div class="modal-head">
                <h2 class="modal-title" id="event-modal-title">Add Event</h2>
                <button class="icon-button" type="button" data-modal-close="event-modal" aria-label="Close">
                    <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"></path></svg>
                </button>
            </div>
            <form id="event-form" class="staff-form" novalidate>
                <input type="hidden" id="event-id" name="id" value="">
                <div class="form-grid">
                    <div class="field">
                        <label for="event-name">Event name <span class="required">*</span></label>
                        <input id="event-name" name="name" type="text" maxlength="160" required>
                        <p class="field-error" data-error-for="name" role="alert"></p>
                    </div>
                    <div class="field">
                        <label for="event-status-select">Status</label>
                        <select id="event-status-select" name="status">
                            <option value="draft">Draft</option>
                            <option value="published">Published</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="event-start">Start date <span class="required">*</span></label>
                        <input id="event-start" name="start_date" type="date" required>
                        <p class="field-error" data-error-for="start_date" role="alert"></p>
                    </div>
                    <div class="field">
                        <label for="event-end">End date <span class="required">*</span></label>
                        <input id="event-end" name="end_date" type="date" required>
                        <p class="field-error" data-error-for="end_date" role="alert"></p>
                    </div>
                    <div class="field">
                        <label for="event-venue">Venue</label>
                        <input id="event-venue" name="venue" type="text" maxlength="255">
                    </div>
                </div>
                <div class="field">
                    <label for="event-description">Description</label>
                    <textarea id="event-description" name="description" rows="3" maxlength="2000"></textarea>
                </div>
                <div class="modal-actions">
                    <button class="btn btn-outline" type="button" data-modal-close="event-modal">Cancel</button>
                    <button class="btn btn-primary" type="button" id="event-save-button">Save Event</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal" id="event-registrations-modal" hidden>
        <div class="modal-backdrop" data-modal-close="event-registrations-modal"></div>
        <div class="modal-panel modal-wide" role="dialog" aria-modal="true" tabindex="-1">
            <div class="modal-head">
                <h2 class="modal-title" id="event-registrations-title">Registrations</h2>
                <button class="icon-button" type="button" data-modal-close="event-registrations-modal" aria-label="Close">
                    <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"></path></svg>
                </button>
            </div>
            <div class="table-wrap">
                <table class="staff-table">
                    <thead>
                        <tr>
                            <th scope="col">Reg #</th>
                            <th scope="col">Name</th>
                            <th scope="col">Email</th>
                            <th scope="col">Phone</th>
                            <th scope="col">Org</th>
                            <th scope="col">Registered</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody id="event-registrations-body"></tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal" id="staff-modal" hidden>
        <div class="modal-backdrop" data-modal-close="staff-modal"></div>
        <div class="modal-panel modal-wide" role="dialog" aria-modal="true" aria-labelledby="staff-modal-title" tabindex="-1">
            <div class="modal-head">
                <h2 class="modal-title" id="staff-modal-title">Add Staff</h2>
                <button class="icon-button" type="button" data-modal-close="staff-modal" aria-label="Close">
                    <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false">
                        <path d="M6 6l12 12M18 6 6 18"></path>
                    </svg>
                </button>
            </div>
            <form id="staff-form" class="staff-form" novalidate>
                <input type="hidden" id="staff-id" name="id" value="">
                <div class="form-grid">
                    <div class="field">
                        <label for="staff-name">Full name <span class="required">*</span></label>
                        <input id="staff-name" name="name" type="text" maxlength="160" autocomplete="off" required>
                        <p class="field-error" data-error-for="name" role="alert"></p>
                    </div>
                    <div class="field">
                        <label for="staff-title">Job title</label>
                        <input id="staff-title" name="title" type="text" maxlength="160" autocomplete="off">
                        <p class="field-error" data-error-for="title" role="alert"></p>
                    </div>
                    <div class="field">
                        <label for="staff-branch">Branch</label>
                        <select id="staff-branch" name="branch">
                            <?php foreach ($branches as $branch): ?>
                                <option value="<?= e($branch) ?>"><?= e($branch) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="field-error" data-error-for="branch" role="alert"></p>
                    </div>
                    <div class="field">
                        <label for="staff-phone">Phone <span class="required">*</span></label>
                        <input id="staff-phone" name="phone" type="tel" inputmode="tel" maxlength="24" autocomplete="off" placeholder="0712 345 678" required>
                        <p class="field-error" data-error-for="phone" role="alert"></p>
                    </div>
                    <div class="field">
                        <label for="staff-whatsapp">WhatsApp number</label>
                        <input id="staff-whatsapp" name="whatsapp" type="tel" inputmode="tel" maxlength="24" autocomplete="off" placeholder="0712 345 678">
                        <p class="field-error" data-error-for="whatsapp" role="alert"></p>
                    </div>
                    <div class="field">
                        <label for="staff-email">Email</label>
                        <input id="staff-email" name="email" type="email" maxlength="190" autocomplete="off">
                        <p class="field-error" data-error-for="email" role="alert"></p>
                    </div>
                    <div class="field">
                        <label for="staff-linkedin">LinkedIn URL</label>
                        <input id="staff-linkedin" name="linkedin" type="url" maxlength="255" autocomplete="off" placeholder="https://www.linkedin.com/in/username">
                        <p class="field-error" data-error-for="linkedin" role="alert"></p>
                    </div>
                    <div class="field">
                        <label for="staff-website">Website</label>
                        <input id="staff-website" name="website" type="url" maxlength="255" autocomplete="off">
                        <p class="field-error" data-error-for="website" role="alert"></p>
                    </div>
                    <div class="field field-full">
                        <label for="staff-address">Office address</label>
                        <input id="staff-address" name="address" type="text" maxlength="255" autocomplete="off">
                        <p class="field-error" data-error-for="address" role="alert"></p>
                    </div>
                    <div class="field field-full">
                        <label for="staff-photo">Photo</label>
                        <div class="photo-row">
                            <div class="photo-preview" id="photo-preview" aria-hidden="true">
                                <img id="photo-preview-image" alt="" hidden>
                                <span id="photo-preview-initials">?</span>
                            </div>
                            <div class="photo-controls">
                                <input id="staff-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
                                <p class="hint">JPG, PNG or WebP. Max 2 MB. Square photos look best.</p>
                                <p class="field-error" data-error-for="photo" role="alert"></p>
                            </div>
                        </div>
                    </div>
                    <div class="field field-full">
                        <label class="toggle-row" for="staff-active">
                            <input id="staff-active" name="active" type="checkbox" checked>
                            <span class="toggle-track" aria-hidden="true"></span>
                            <span>Active</span>
                        </label>
                    </div>
                </div>
                <div class="modal-actions">
                    <button class="btn btn-outline" type="button" data-modal-close="staff-modal">Cancel</button>
                    <button class="btn btn-primary" type="submit" id="staff-save-button">Save Staff</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal" id="confirm-modal" hidden>
        <div class="modal-backdrop" data-modal-close="confirm-modal"></div>
        <div class="modal-panel" role="alertdialog" aria-modal="true" aria-labelledby="confirm-title" aria-describedby="confirm-message" tabindex="-1">
            <h2 class="modal-title" id="confirm-title">Delete staff?</h2>
            <p class="modal-text" id="confirm-message"></p>
            <div class="modal-actions">
                <button class="btn btn-outline" type="button" id="confirm-cancel">Cancel</button>
                <button class="btn btn-danger" type="button" id="confirm-action">Delete</button>
            </div>
        </div>
    </div>

    <div class="modal" id="import-modal" hidden>
        <div class="modal-backdrop" data-modal-close="import-modal"></div>
        <div class="modal-panel modal-wide" role="dialog" aria-modal="true" aria-labelledby="import-title" tabindex="-1">
            <div class="modal-head">
                <h2 class="modal-title" id="import-title">Import staff from CSV</h2>
                <button class="icon-button" type="button" data-modal-close="import-modal" aria-label="Close">
                    <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false">
                        <path d="M6 6l12 12M18 6 6 18"></path>
                    </svg>
                </button>
            </div>
            <p class="modal-text">Columns: name, title, branch, phone, whatsapp, email, linkedin, website, address. The name and phone columns are required. Maximum 500 rows.</p>
            <div class="field">
                <label for="import-file">CSV file</label>
                <input id="import-file" name="csv" type="file" accept=".csv,text/csv">
                <p class="field-error" id="import-error" role="alert" hidden></p>
            </div>
            <div id="import-preview" class="import-preview" hidden>
                <p class="import-summary" id="import-summary"></p>
                <div class="table-wrap table-wrap-small">
                    <table class="import-table">
                        <thead>
                            <tr><th scope="col">Row</th><th scope="col">Name</th><th scope="col">Phone</th><th scope="col">Status</th></tr>
                        </thead>
                        <tbody id="import-preview-body"></tbody>
                    </table>
                </div>
            </div>
            <div id="import-result" class="import-result" hidden></div>
            <div class="modal-actions">
                <button class="btn btn-outline" type="button" data-modal-close="import-modal">Cancel</button>
                <button class="btn btn-outline" type="button" id="import-preview-button">Preview</button>
                <button class="btn btn-primary" type="button" id="import-commit-button" hidden>Import valid rows</button>
            </div>
        </div>
    </div>

    <div class="toast" id="toast" role="status" aria-live="polite" hidden></div>
<?php endif; ?>

<script type="application/json" id="admin-data"><?= json_for_html([
    'authenticated' => $authenticated,
    'csrf' => $csrf,
    'companyWebsite' => $companyWebsite,
    'baseUrl' => $baseUrl,
    'basePath' => Aatl\Http::basePath(),
    'branches' => $branches,
    'branchAddresses' => $branchAddresses,
]) ?></script>
<script type="module" src="<?= e(asset('js/admin.js')) ?>"></script>
<footer class="site-footer">
    <p>&copy; 2026 Powered by Alpha Integrated Management System.</p>
</footer>
<script type="module" src="<?= e(asset('js/pwa.js')) ?>"></script>
</body>
</html>
