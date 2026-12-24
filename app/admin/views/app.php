<!doctype html>
<html lang="en-ZA">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#f8f4ec">
<title>Alora shop</title>
<link rel="manifest" href="/admin/app/manifest.webmanifest">
<link rel="icon" href="/assets/app/icon-192.png">
<link rel="apple-touch-icon" href="/assets/app/icon-192.png">
<link rel="stylesheet" href="<?= asset('app/app.css') ?>">
</head>
<body data-worker="<?= asset('app/studio-worker.js') ?>">
<main id="view" tabindex="-1"><p class="wait">Opening…</p></main>
<nav id="tabs" aria-label="App"></nav>
<div id="toast" role="status" aria-live="polite"></div>
<noscript>The Alora app needs JavaScript.</noscript>
<script type="module" src="<?= asset('app/app.js') ?>"></script>
</body>
</html>
