<?php
/**
 * One-time download of a paid digital product: /download/{token}/
 * GET shows a page with a Download button, so email link scanners that open links cannot use up the download.
 * POST hands over the file once (Content-Disposition: attachment) and marks the link used.
 */
require_once __DIR__ . '/../shop.php';

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
$d = q("SELECT d.*, o.number, o.status, o.access_token FROM downloads d JOIN orders o ON o.id = d.order_id WHERE d.token = ?", [$m[1]])->fetch();
if (!$d) {
    not_found();
}
$paid = in_array($d['status'], ['paid', 'packed', 'shipped', 'completed'], true);
$expired = $d['expires_at'] <= gmdate('Y-m-d H:i:s');
$file = DIGITAL_DIR . '/' . basename($d['file']);
$problem = match (true) {
    !$paid => 'This order has not been paid, so the download is not available.',
    $d['used_at'] !== null => 'This link has already been used. Each download link works once. Need it again? WhatsApp us with your order number and we will help.',
    $expired => 'This link has expired (links last ' . DOWNLOAD_DAYS . ' days). WhatsApp us with your order number and we will send a new one.',
    !is_file($file) => 'Sorry, the file is not available right now. Please WhatsApp us with your order number.',
    default => null,
};

if ($method === 'POST' && !$problem) {
    // Claim the link first; only one request can win, so a double click cannot download twice.
    $won = q("UPDATE downloads SET used_at = datetime('now') WHERE id = ? AND used_at IS NULL AND expires_at > datetime('now')", [$d['id']])->rowCount();
    if ($won) {
        q("INSERT INTO order_events (order_id, status, note) VALUES (?, ?, ?)", [$d['order_id'], $d['status'], 'Downloaded: ' . $d['name']]);
        $name = 'alora-' . trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($d['name'])), '-') . '.' . strtolower(pathinfo($file, PATHINFO_EXTENSION));
        while (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: ' . (str_ends_with($file, '.pdf') ? 'application/pdf' : 'application/octet-stream'));
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Content-Length: ' . filesize($file));
        header('X-Content-Type-Options: nosniff');
        readfile($file);
        exit;
    }
    $problem = 'This link has already been used. Each download link works once.';
}

view('download', [
    'title' => 'Your download',
    'd' => $d,
    'problem' => $problem,
    'orderLink' => site_url('/order/' . rawurlencode($d['number']) . '/?t=' . $d['access_token']),
]);
