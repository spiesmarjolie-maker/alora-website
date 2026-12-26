<?php
declare(strict_types=1);
/** Orders: totals, coupons, creating orders, payment, stock. */

require_once __DIR__ . '/mail.php';
require_once __DIR__ . '/push.php';

// Colours customers pick for a Teachers Box and for DIY paints (owner: "same colours as the Teachers Box").
const BOX_COLOURS = ['blue' => 'Sky blue', 'purple' => 'Purple', 'green' => 'Green', 'pink' => 'Pink',
    'white' => 'White', 'yellow' => 'Yellow', 'orange' => 'Orange', 'red' => 'Red', 'peach' => 'Peach',
    'lightbrown' => 'Light brown', 'brown' => 'Brown', 'darkbrown' => 'Dark brown', 'beige' => 'Beige',
    'lavender' => 'Lavender', 'lightblue' => 'Light blue', 'turquoise' => 'Turquoise', 'lightgreen' => 'Light green',
    'olive' => 'Olive green', 'lime' => 'Lime green', 'grey' => 'Grey', 'black' => 'Black', 'gold' => 'Gold',
    'silver' => 'Silver'];

// Digital products: the paid files live outside the web root and are only served through a one-time link.
const DIGITAL_DIR = STORAGE . '/digital';
const DOWNLOAD_DAYS = 7;
const DIGITAL_SHIP = ['name' => 'Instant download (no delivery)', 'price_cents' => 0, 'needs_address' => 0];

// Customers' own pictures (Teachers Box lid, printed cookies): kept outside the web root, only staff can open them.
const PICTURE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/heic' => 'heic', 'image/heif' => 'heic'];
// Products where the customer may add a picture that we print for them.
const PICTURE_PRODUCTS = ['paint-your-own-cookie-box'];

/** Save a customer's picture. Returns [file name or null when none was chosen, error message or null]. */
function save_customer_picture(?array $f): array
{
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 10 * 1024 * 1024) {
        return [null, 'That picture could not be uploaded. Please use a photo under 10 MB.'];
    }
    $ext = PICTURE_TYPES[(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name'])] ?? null;
    if (!$ext || ($ext !== 'heic' && !@getimagesize($f['tmp_name']))) {
        return [null, 'Please upload a photo (JPG, PNG, WEBP or iPhone HEIC).'];
    }
    $dir = STORAGE . '/uploads/teachers-box';
    is_dir($dir) || mkdir($dir, 0750, true);
    $name = date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . $ext;
    return move_uploaded_file($f['tmp_name'], "$dir/$name") ? [$name, null] : [null, 'That picture could not be saved. Please try again.'];
}

/** What staff need to know to make what is in the bag, one line each: goes into the order note (and the WhatsApp order). */
function bag_notes(): array
{
    $bag = bag();
    $notes = [];
    $inBag = fn (string $like) => array_sum(array_intersect_key($bag, array_flip(q('SELECT id FROM products WHERE slug LIKE ?', [$like])->fetchAll(PDO::FETCH_COLUMN))));
    // Printed cookies: the customer's own picture, one per box still in the bag.
    foreach (PICTURE_PRODUCTS as $slug) {
        if (!empty($_SESSION['pictures'][$slug]) && ($n = $inBag($slug))) {
            $notes = array_merge($notes, array_slice($_SESSION['pictures'][$slug], -$n));
        }
    }
    // DIY paint-your-own: which flower, letters, house designs and paint colours.
    if (!empty($_SESSION['diy']) && $inBag('diy-%')) {
        $notes = array_merge($notes, array_values($_SESSION['diy']));
    }
    // Teachers Boxes: name, design, picture link and what to pack, one line per box still in the bag.
    if (!empty($_SESSION['teachers_boxes']) && ($n = $inBag('teachers-box') + $inBag('teachers-box-combo-%'))) {
        $notes = array_merge($notes, array_slice($_SESSION['teachers_boxes'], -$n));
    }
    if (!empty($_SESSION['box']) && $inBag('build-a-box-gift-box')) {
        $notes[] = 'BUILD A BOX, pack together: ' . implode(', ', $_SESSION['box']);
    }
    return $notes;
}

const PROVINCES = ['Eastern Cape', 'Free State', 'Gauteng', 'KwaZulu-Natal', 'Limpopo', 'Mpumalanga', 'North West', 'Northern Cape', 'Western Cape'];

function is_dev(): bool
{
    return PHP_SAPI === 'cli-server' || PHP_SAPI === 'cli';
}

function site_url(string $path = '/'): string
{
    if ($u = setting('site_url')) {
        return rtrim($u, '/') . $path;
    }
    $https = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $path;
}

/** Pick up yourself: opens WhatsApp with the bag written out. It never carries an address; the owner answers personally. */
function pickup_link(array $lines, int $subtotal): string
{
    $notes = preg_replace('#, picture /admin/uploads/\d{8}-[a-f0-9]{16}\.\w+#', ' (I will send my picture here)', implode("\n", bag_notes()));
    return whatsapp_link("Hi Alora! I'd like to pick up my order myself:\n"
        . implode("\n", array_map(fn ($l) => "{$l['qty']} × {$l['name']}", $lines))
        . "\nTotal: " . money($subtotal) . ($notes ? "\n\n$notes" : '') . "\n\nWhen and where can I collect it?");
}

/** Returns [coupon row, discount in cents] or [null, 0, error message]. */
function coupon_for(string $code, int $subtotal): array
{
    $code = trim($code);
    if ($code === '') {
        return [null, 0, null];
    }
    $c = q('SELECT * FROM coupons WHERE code = ? AND active = 1', [$code])->fetch();
    $err = match (true) {
        !$c => 'That discount code does not exist.',
        $c['expires_at'] && $c['expires_at'] < date('Y-m-d') => 'That discount code has expired.',
        $c['usage_limit'] !== null && $c['used_count'] >= $c['usage_limit'] => 'That discount code has been used up.',
        $subtotal < $c['min_spend_cents'] => 'That code needs a minimum spend of ' . money((int) $c['min_spend_cents']) . '.',
        default => null,
    };
    if ($err) {
        return [null, 0, $err];
    }
    $off = $c['type'] === 'percent' ? intdiv($subtotal * (int) $c['amount'], 100) : (int) $c['amount'];
    return [$c, min($off, $subtotal), null];
}

/**
 * Create a pending order from the bag. Prices and stock are re-read from the database,
 * never trusted from the browser. Returns the order row.
 */
function create_order(array $lines, array $buyer, array $ship, ?array $coupon, int $discount): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $no = (int) setting('next_order_no', '10001');
        set_setting('next_order_no', (string) ($no + 1));
        $subtotal = array_sum(array_column($lines, 'line_cents'));
        $total = $subtotal - $discount + (int) $ship['price_cents'];
        q('INSERT INTO orders (number, customer_id, email, name, phone, address_json, shipping_name, shipping_cents,
             subtotal_cents, discount_cents, total_cents, coupon_code, customer_note, access_token)
           VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [
            setting('order_prefix', 'AL-') . $no, $buyer['customer_id'] ?? null, $buyer['email'], $buyer['name'], $buyer['phone'],
            json_encode($buyer['address'], JSON_UNESCAPED_UNICODE), $ship['name'], (int) $ship['price_cents'],
            $subtotal, $discount, $total, $coupon['code'] ?? null, $buyer['note'], bin2hex(random_bytes(16)),
        ]);
        $id = (int) $pdo->lastInsertId();
        foreach ($lines as $l) {
            q('INSERT INTO order_items (order_id, product_id, name, unit_cents, qty) VALUES (?,?,?,?,?)',
                [$id, $l['id'], $l['name'], $l['price_cents'], $l['qty']]);
        }
        q("INSERT INTO order_events (order_id, status, note) VALUES (?, 'pending', 'Order placed, waiting for payment')", [$id]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    notify_order($id, 'placed');
    return order_by_id($id);
}

function order_by_id(int $id): ?array
{
    return q('SELECT * FROM orders WHERE id = ?', [$id])->fetch() ?: null;
}

function order_items(int $orderId): array
{
    return q('SELECT oi.*, p.slug, p.digital_file, (SELECT path FROM product_images i WHERE i.product_id = oi.product_id ORDER BY sort LIMIT 1) AS image
              FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ?', [$orderId])->fetchAll();
}

/** Take stock for each item; a bundle takes stock from the products inside it. Untracked stock (NULL) is left alone. */
function deduct_stock(int $orderId): array
{
    $short = [];
    foreach (q('SELECT product_id, qty, name FROM order_items WHERE order_id = ? AND product_id IS NOT NULL', [$orderId]) as $it) {
        $parts = q('SELECT product_id, qty FROM bundle_items WHERE bundle_id = ?', [$it['product_id']])->fetchAll()
            ?: [['product_id' => $it['product_id'], 'qty' => 1]];
        foreach ($parts as $part) {
            $need = $it['qty'] * $part['qty'];
            $left = q('SELECT stock_qty FROM products WHERE id = ?', [$part['product_id']])->fetchColumn();
            if ($left === null || $left === false) {
                continue;
            }
            if ((int) $left < $need) {
                $short[] = $it['name'];
            }
            q('UPDATE products SET stock_qty = MAX(0, stock_qty - ?), updated_at = datetime(\'now\') WHERE id = ?', [$need, $part['product_id']]);
            move_option_stock((int) $part['product_id'], $it['name'], -$need);
        }
    }
    return $short;
}

/**
 * Payment confirmed: mark paid once (Payfast may notify more than once), take stock, count the coupon, send emails.
 */
function mark_paid(array $order, string $payfastId): void
{
    $pdo = db();
    $pdo->beginTransaction();
    $done = q("UPDATE orders SET status = 'paid', payfast_id = ?, paid_at = datetime('now'), updated_at = datetime('now')
               WHERE id = ? AND status = 'pending'", [$payfastId, $order['id']])->rowCount();
    if (!$done) {
        $pdo->rollBack();
        return;
    }
    $short = deduct_stock((int) $order['id']);
    if ($order['coupon_code']) {
        q('UPDATE coupons SET used_count = used_count + 1 WHERE code = ?', [$order['coupon_code']]);
    }
    $links = make_downloads((int) $order['id']);
    $note = 'Payment received via Payfast (' . $payfastId . ')' . ($links ? ". $links download link(s) made" : '') . ($short ? '. Low stock on: ' . implode(', ', $short) : '');
    q("INSERT INTO order_events (order_id, status, note) VALUES (?, 'paid', ?)", [$order['id'], $note]);
    $pdo->commit();

    $order = order_by_id((int) $order['id']);
    send_order_email($order, 'paid');
    send_shop_email($order, $short);
    notify_order((int) $order['id'], 'paid');
}

function order_url(array $order): string
{
    return site_url('/order/' . rawurlencode($order['number']) . '/?t=' . $order['access_token']);
}

/** After payment: one link per digital item, each good for one download within DOWNLOAD_DAYS. Returns how many were made. */
function make_downloads(int $orderId): int
{
    $n = 0;
    foreach (q('SELECT oi.product_id, oi.name, p.digital_file FROM order_items oi JOIN products p ON p.id = oi.product_id
                WHERE oi.order_id = ? AND p.digital_file IS NOT NULL AND p.digital_file != \'\'', [$orderId]) as $it) {
        q("INSERT INTO downloads (order_id, product_id, name, file, token, expires_at) VALUES (?,?,?,?,?, datetime('now', ?))",
            [$orderId, $it['product_id'], $it['name'], $it['digital_file'], bin2hex(random_bytes(24)), '+' . DOWNLOAD_DAYS . ' days']);
        $n++;
    }
    return $n;
}

function order_downloads(int $orderId): array
{
    return q("SELECT *, (used_at IS NULL AND expires_at > datetime('now')) AS usable FROM downloads WHERE order_id = ? ORDER BY id", [$orderId])->fetchAll();
}

function download_url(array $d): string
{
    return site_url('/download/' . $d['token'] . '/');
}

/** True when nothing in the order needs posting. */
function order_is_digital(array $items): bool
{
    return $items && !array_filter($items, fn ($i) => empty($i['digital_file']));
}
