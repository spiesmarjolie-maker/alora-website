<?php
declare(strict_types=1);

// The phone app's photo studio needs these on its script files (on the live server .htaccess adds them).
if (PHP_SAPI === 'cli-server' && preg_match('#^/assets/app/[\w./-]+\.(mjs|js|wasm)$#', $p = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)) && !str_contains($p, '..') && is_file(__DIR__ . $p)) {
    header('Content-Type: ' . (str_ends_with($p, '.wasm') ? 'application/wasm' : 'text/javascript'));
    header('Cross-Origin-Embedder-Policy: require-corp');
    readfile(__DIR__ . $p);
    return true;
}
// Local dev server (php -S) serves real files itself.
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

// On xneelo the web folder is a link to /usr/www/users/{user}; app/ and storage/ sit in /usr/home/{user}.
$home = '/usr/home/' . basename(__DIR__);
define('APP', @is_file("$home/app/bootstrap.php") ? "$home/app" : __DIR__ . '/../app');
if (PHP_SAPI !== 'cli-server') {
    ini_set('display_errors', '0');   // errors go to the log, never to customers
}
require APP . '/bootstrap.php';

$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
$method = $_SERVER['REQUEST_METHOD'];

// Old WordPress addresses.
if ($to = q('SELECT new_path FROM redirects WHERE old_path = ?', [$path])->fetchColumn()) {
    redirect($to, 301);
}
// One canonical form: trailing slash on pages.
if ($path !== '/' && !str_ends_with($path, '/') && !str_contains(basename($path), '.')) {
    // Leading slashes/backslashes collapsed: "//evil.com/x" must not become a redirect to another site.
    redirect('/' . ltrim($path, '/\\') . '/' . (($_SERVER['QUERY_STRING'] ?? '') ? '?' . $_SERVER['QUERY_STRING'] : ''), 301);
}

// Privacy-friendly stats: one counter per page per day, nothing about the visitor.
if ($method === 'GET' && !preg_match('#^/(admin|account|order|payfast|bag|checkout|download|invoice)/#', $path)) {
    register_shutdown_function(function () use ($path) {
        if (http_response_code() === 200) {
            q('INSERT INTO page_views (day, path, views) VALUES (?, ?, 1) ON CONFLICT(day, path) DO UPDATE SET views = views + 1', [date('Y-m-d'), $path]);
        }
    });
}

require_once APP . '/push.php';
daily_reminder();                          // "still to send out", once a day, after the page has been sent

$m = [];
match (true) {
    $path === '/' => require APP . '/pages/home.php',
    $path === '/shop/' => require APP . '/pages/shop.php',
    $path === '/search/suggest/' => require APP . '/pages/suggest.php',
    (bool) preg_match('#^/product-category/([a-z0-9-]+)/$#', $path, $m) => require APP . '/pages/shop.php',
    (bool) preg_match('#^/product/([a-z0-9-]+)/$#', $path, $m) => require APP . '/pages/product.php',
    in_array($path, ['/mystery-scoop/', '/build-a-box/'], true) => require APP . '/pages/specials.php',
    $path === '/blind-date-with-a-book/' => require APP . '/pages/blind-date.php',
    $path === '/events/' => require APP . '/pages/events.php',
    $path === '/teachers-box/' => require APP . '/pages/teachers-box.php',
    $path === '/diy/' => require APP . '/pages/diy.php',
    $path === '/bag/' => require APP . '/pages/bag.php',
    $path === '/checkout/' => require APP . '/pages/checkout.php',
    str_starts_with($path, '/account/') => require APP . '/pages/account.php',
    str_starts_with($path, '/admin/') => require APP . '/admin/router.php',
    $path === '/payfast/notify/' => require APP . '/pages/payfast-notify.php',
    (bool) preg_match('#^/download/([a-f0-9]{48})/$#', $path, $m) => require APP . '/pages/download.php',
    (bool) preg_match('#^/order/([A-Z]{1,4}-\d+)/$#', $path, $m) => require APP . '/pages/order.php',
    (bool) preg_match('#^/invoice/(EV-\d+)/$#', $path, $m) => require APP . '/pages/event-invoice.php',
    in_array($path, ['/about/', '/personalised/', '/contact/', '/terms/', '/privacy/'], true)
        => view(trim($path, '/'), ['title' => ucfirst(trim($path, '/'))]),
    default => not_found(),
};
