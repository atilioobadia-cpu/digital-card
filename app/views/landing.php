<?php require __DIR__ . '/partials/head.php'; ?>
<main class="page page-landing">
    <header class="hero">
        <img class="brand-logo" src="<?= e(asset('logo.png')) ?>" alt="Alpha Associates Tanzania Limited" width="148" height="28">
        <h1 class="page-title">Alpha Associates Tanzania Limited</h1>
        <p class="page-sub">Digital business cards and event attendance.</p>
    </header>

    <section class="landing-options" aria-label="Choose a service">
        <a class="landing-card" href="<?= e(app_url('/cards')) ?>">
            <span class="landing-card-title">Business Card</span>
            <span class="landing-card-text">Search staff and view digital business cards.</span>
        </a>
        <a class="landing-card" href="<?= e(app_url('/events')) ?>">
            <span class="landing-card-title">Event Attendance</span>
            <span class="landing-card-text">Register and confirm attendance for events.</span>
        </a>
    </section>
</main>

<?php require __DIR__ . '/partials/not-registered.php'; ?>

<footer class="site-footer">
    <p>Powered by Alpha Integrated Management System.</p>
</footer>
<script type="module" src="<?= e(asset('js/pwa.js')) ?>"></script>
</body>
</html>