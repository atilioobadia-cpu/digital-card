<?php require __DIR__ . '/partials/head.php'; ?>
<main class="page page-event-register">
    <header class="hero">
        <h1 class="page-title" id="event-name"><?= e($event['name']) ?></h1>
        <?php if (!empty($event['description'])): ?>
            <p class="page-sub"><?= e($event['description']) ?></p>
        <?php endif; ?>
    </header>

    <section class="event-details" aria-label="Event details">
        <dl class="event-meta">
            <div><dt>Event dates</dt><dd><?= e($event['start_date']) ?> to <?= e($event['end_date']) ?></dd></div>
            <?php if (!empty($event['venue'])): ?>
                <div><dt>Venue</dt><dd><?= e($event['venue']) ?></dd></div>
            <?php endif; ?>
        </dl>
    </section>

    <form id="registration-form" class="staff-form" novalidate>
        <div class="form-grid">
            <div class="field">
                <label for="reg-name">Full name <span class="required">*</span></label>
                <input id="reg-name" name="full_name" type="text" maxlength="160" autocomplete="name" required>
                <p class="field-error" data-error-for="full_name" role="alert"></p>
            </div>
            <div class="field">
                <label for="reg-email">Email address <span class="required">*</span></label>
                <input id="reg-email" name="email" type="email" maxlength="190" autocomplete="email" required>
                <p class="field-error" data-error-for="email" role="alert"></p>
            </div>
            <div class="field">
                <label for="reg-phone">Phone number <span class="required">*</span></label>
                <input id="reg-phone" name="phone" type="tel" maxlength="32" autocomplete="tel" required>
                <p class="field-error" data-error-for="phone" role="alert"></p>
            </div>
            <div class="field">
                <label for="reg-org">Organization / Company</label>
                <input id="reg-org" name="organization" type="text" maxlength="160" autocomplete="organization">
                <p class="field-error" data-error-for="organization" role="alert"></p>
            </div>
            <div class="field">
                <label for="reg-event">Event name</label>
                <input id="reg-event" type="text" value="<?= e($event['name']) ?>" readonly>
            </div>
            <div class="field">
                <label for="reg-date">Registration date</label>
                <input id="reg-date" type="text" value="<?= e($registrationDate) ?>" readonly>
            </div>
        </div>
        <input type="hidden" id="event-slug" value="<?= e($event['slug']) ?>">
        <button class="btn btn-primary btn-block" type="submit" id="reg-submit">Register &amp; Attend</button>
        <p class="search-status" id="reg-status" role="status" aria-live="polite"></p>
    </form>

    <div class="modal" id="result-modal" hidden>
        <div class="modal-backdrop" data-modal-close="result-modal"></div>
        <div class="modal-panel" role="dialog" aria-modal="true" tabindex="-1">
            <h2 class="modal-title" id="result-title">Registration complete</h2>
            <p class="modal-text" id="result-message"></p>
            <p class="modal-text" id="result-number"></p>
            <button class="btn btn-primary btn-block" data-modal-close="result-modal" type="button">OK</button>
        </div>
    </div>
</main>

<script type="application/json" id="page-data"><?= json_for_html([
    'event' => $event,
    'basePath' => Aatl\Http::basePath(),
    'baseUrl' => Aatl\Http::baseUrl(),
    'registrationDate' => $registrationDate,
]) ?></script>
<script type="module" src="<?= e(asset('js/event-register.js')) ?>"></script>

<footer class="site-footer">
    <p>Powered by Alpha Integrated Management System.</p>
</footer>
<script type="module" src="<?= e(asset('js/pwa.js')) ?>"></script>
</body>
</html>