<?php
/** PDF orders: who bought which download, whether they have fetched it, and a new link when they need one. */

// The PDF itself, so staff can check it or send it by hand (for example for an order paid by EFT).
if (($parts[1] ?? '') === 'file') {
    $p = q("SELECT name, digital_file FROM products WHERE id = ? AND digital_file IS NOT NULL AND digital_file != ''", [(int) ($parts[2] ?? 0)])->fetch();
    $file = $p ? DIGITAL_DIR . '/' . basename($p['digital_file']) : '';
    if (!$p || !is_file($file)) {
        not_found();
    }
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="alora-' . slugify($p['name']) . '.pdf"');
    header('Content-Length: ' . filesize($file));
    readfile($file);
    return;
}

const PAID_STATUSES = "('paid', 'packed', 'shipped', 'completed')";

if ($method === 'POST') {
    $d = q('SELECT d.* FROM downloads d JOIN orders o ON o.id = d.order_id WHERE d.id = ? AND o.status IN ' . PAID_STATUSES, [(int) ($_POST['download'] ?? 0)])->fetch() ?: not_found();
    // A fresh link, and the old one stops working, so there is only ever one open link per PDF.
    q("UPDATE downloads SET expires_at = datetime('now') WHERE order_id = ? AND product_id IS ? AND used_at IS NULL", [$d['order_id'], $d['product_id']]);
    q("INSERT INTO downloads (order_id, product_id, name, file, token, expires_at) VALUES (?,?,?,?,?, datetime('now', ?))",
        [$d['order_id'], $d['product_id'], $d['name'], $d['file'], bin2hex(random_bytes(24)), '+' . DOWNLOAD_DAYS . ' days']);
    $order = order_by_id((int) $d['order_id']);
    q('INSERT INTO order_events (order_id, status, note, by_staff, emailed) VALUES (?, ?, ?, ?, 1)', [$order['id'], $order['status'], 'New download link sent: ' . $d['name'], $me['id']]);
    send_order_email($order, 'download');
    flash('A new link for "' . $d['name'] . '" was emailed to ' . $order['email'] . '. It works once and lasts ' . DOWNLOAD_DAYS . ' days.');
    redirect('/admin/pdf-orders/');
}

// The newest link per order and PDF tells the story; older ones were replaced.
$rows = q("SELECT d.*, o.number, o.name AS customer, o.email, o.phone, o.paid_at, o.status AS order_status,
             (d.used_at IS NULL AND d.expires_at > datetime('now')) AS usable,
             (SELECT MAX(x.used_at) FROM downloads x WHERE x.order_id = d.order_id AND x.product_id IS d.product_id) AS last_used
           FROM downloads d JOIN orders o ON o.id = d.order_id
           WHERE d.id = (SELECT MAX(y.id) FROM downloads y WHERE y.order_id = d.order_id AND y.product_id IS d.product_id)
           ORDER BY d.id DESC LIMIT 300")->fetchAll();
$products = q("SELECT p.id, p.name, p.price_cents, p.active, p.digital_file,
                 (SELECT COUNT(DISTINCT d.order_id) FROM downloads d WHERE d.product_id = p.id) AS sold
               FROM products p WHERE p.digital_file IS NOT NULL AND p.digital_file != '' ORDER BY p.name")->fetchAll();

admin_view('pdfs', ['title' => 'PDF orders', 'rows' => $rows, 'products' => $products,
    'payLive' => setting('payfast_mode') === 'live' && setting('payfast_merchant_id') && setting('payfast_merchant_key'),
    'mailFrom' => setting('mail_from') ?: setting('email', '')]);
