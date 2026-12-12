<?php require __DIR__ . '/partials/head.php'; ?>
<main class="page page-home">
    <header class="hero">
        <img class="brand-logo" src="<?= e(asset('logo.png')) ?>" alt="Alpha Associates Tanzania Limited" width="148" height="28">
        <h1 class="page-title">Staff Directory</h1>
        <p class="page-sub">Search for a team member to view their digital business card.</p>
    </header>

    <section class="directory" aria-label="Staff directory">
        <div class="search-box">
            <svg class="search-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false">
                <circle cx="11" cy="11" r="7"></circle>
                <path d="m20 20-3.2-3.2"></path>
            </svg>
            <input
                id="staff-search"
                class="search-input"
                type="search"
                placeholder="Search by name"
                aria-label="Search staff by name"
                role="combobox"
                aria-expanded="false"
                aria-controls="search-results"
                aria-autocomplete="list"
                autocomplete="off"
                spellcheck="false"
                maxlength="120">
        </div>
        <p id="search-status" class="search-status" role="status" aria-live="polite"></p>
        <ul id="search-results" class="search-results" role="listbox" aria-label="Matching staff" hidden></ul>
    </section>

    <div id="card-slot" class="card-slot"></div>
</main>

<?php require __DIR__ . '/partials/not-registered.php'; ?>

<script type="application/json" id="page-data"><?= json_for_html([
    'notRegistered' => $notRegistered,
    'basePath' => Aatl\Http::basePath(),
    'baseUrl' => Aatl\Http::baseUrl(),
]) ?></script>
<script type="module" src="<?= e(asset('js/home.js')) ?>"></script>
<footer class="site-footer">
    <p>&copy; <?= date('Y') ?> Alpha Associates Tanzania Limited. Powered by Alpha Integrated Management System.</p>
</footer>
</body>
</html>
