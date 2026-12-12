<?php require __DIR__ . '/partials/head.php'; ?>
<main class="page page-card">
    <div id="card-slot" class="card-slot"></div>
</main>

<?php if ($staff === null): ?>
    <?php require __DIR__ . '/partials/not-registered.php'; ?>
<?php endif; ?>

<script type="application/json" id="page-data"><?= json_for_html([
    'staff' => $staff,
    'notFound' => $staff === null,
    'basePath' => Aatl\Http::basePath(),
    'baseUrl' => Aatl\Http::baseUrl(),
]) ?></script>
<script src="<?= e(asset('vendor/qrcode-generator.js')) ?>"></script>
<script type="module" src="<?= e(asset('js/card-page.js')) ?>"></script>
<footer class="site-footer">
    <p>&copy; <?= date('Y') ?> Alpha Associates Tanzania Limited. Powered by Alpha Integrated Management System.</p>
</footer>
</body>
</html>
