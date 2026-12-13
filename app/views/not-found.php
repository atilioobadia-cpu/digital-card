<?php require __DIR__ . '/partials/head.php'; ?>
<main class="page page-error">
    <img class="brand-logo" src="<?= e(asset('logo.png')) ?>" alt="Alpha Associates Tanzania Limited" width="148" height="28">
    <h1 class="page-title">Page not found</h1>
    <p class="page-sub">The page you are looking for does not exist or has moved.</p>
    <a class="btn btn-primary" href="<?= e(app_url('/')) ?>">Go to Staff Directory</a>
</main>
<footer class="site-footer">
    <p>&copy; 2026 Powered by Alpha Integrated Management System.</p>
</footer>
<script type="module" src="<?= e(asset('js/pwa.js')) ?>"></script>
</body>
</html>
