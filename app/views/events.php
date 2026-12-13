<?php require __DIR__ . '/partials/head.php'; ?>
<main class="page page-events">
    <header class="hero">
        <img class="brand-logo brand-logo-small" src="<?= e(asset('logo.png')) ?>" alt="Alpha Associates Tanzania Limited" width="96" height="18">
        <h1 class="page-title">Events</h1>
        <p class="page-sub">Register and confirm your attendance.</p>
    </header>

    <section class="events-list" aria-label="Published events">
        <?php if (empty($events)): ?>
            <div class="card-empty" id="no-events-state">
                <p class="page-sub">There are currently no events announced. Please check again later.</p>
            </div>
        <?php else: ?>
            <?php foreach ($events as $event): ?>
                <article class="event-card">
                    <h2 class="event-card-title"><?= e($event['name']) ?></h2>
                    <?php if (!empty($event['description'])): ?>
                        <p class="event-card-text"><?= e($event['description']) ?></p>
                    <?php endif; ?>
                    <dl class="event-meta">
                        <div><dt>Start</dt><dd><?= e($event['start_date']) ?></dd></div>
                        <div><dt>End</dt><dd><?= e($event['end_date']) ?></dd></div>
                        <?php if (!empty($event['venue'])): ?>
                            <div><dt>Venue</dt><dd><?= e($event['venue']) ?></dd></div>
                        <?php endif; ?>
                    </dl>
                    <a class="btn btn-primary btn-block" href="<?= e(app_url('/events/' . $event['slug'])) ?>">Register &amp; Attend</a>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <div class="modal" id="no-events-modal" hidden>
        <div class="modal-backdrop" data-modal-close="no-events-modal"></div>
        <div class="modal-panel" role="dialog" aria-modal="true" tabindex="-1">
            <h2 class="modal-title">No Event Announced</h2>
            <p class="modal-text">There are currently no events announced. Please check again later.</p>
            <button class="btn btn-primary btn-block" type="button" data-modal-close="no-events-modal">OK</button>
        </div>
    </div>
</main>

<script type="module" src="<?= e(asset('js/events.js')) ?>"></script>

<footer class="site-footer">
    <p>Powered by Alpha Integrated Management System.</p>
</footer>
<script type="module" src="<?= e(asset('js/pwa.js')) ?>"></script>
</body>
</html>