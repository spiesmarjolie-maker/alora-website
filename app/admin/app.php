<?php
/**
 * /admin/app/… : the Alora phone app. The page itself, its manifest and service worker, and a small JSON API.
 * Only the shop owner's login may use it (staff accounts keep the normal admin); every change is a POST with the CSRF token in a header.
 * @var array $parts @var string $method
 */
require_once __DIR__ . '/../push.php';

$a = array_slice($parts, 1);
$what = $a[0] ?? '';

if ($what === 'manifest.webmanifest') {
    header('Content-Type: application/manifest+json');
    echo json_encode([
        'id' => '/admin/app/', 'name' => 'Alora shop', 'short_name' => 'Alora', 'start_url' => '/admin/app/', 'scope' => '/admin/',
        'display' => 'standalone', 'orientation' => 'portrait', 'background_color' => '#f8f4ec', 'theme_color' => '#f8f4ec', 'lang' => 'en-ZA',
        'icons' => [
            ['src' => '/assets/app/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png'],
            ['src' => '/assets/app/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png'],
            ['src' => '/assets/app/icon-mask.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
        ],
        'shortcuts' => [
            ['name' => 'Add a product', 'url' => '/admin/app/#/add'],
            ['name' => 'Orders', 'url' => '/admin/app/#/orders'],
        ],
    ], JSON_UNESCAPED_SLASHES);
    return;
}
if ($what === 'sw.js') {
    header('Content-Type: text/javascript; charset=utf-8');
    header('Cache-Control: no-cache');
    readfile(PUBLIC_DIR . '/assets/app/sw.js');
    return;
}

$me = staff();

if ($what !== 'api') {
    if (!$me) {
        $_SESSION['admin_after_login'] = '/admin/app/';
        redirect('/admin/login/');
    }
    if ($me['role'] !== 'owner') {
        http_response_code(403);
        admin_view('message', ['title' => 'Owner only', 'message' => 'Only the shop owner can use the phone app.']);
        return;
    }
    // These two let the photo studio use all the phone's processor cores.
    header('Cross-Origin-Opener-Policy: same-origin');
    header('Cross-Origin-Embedder-Policy: require-corp');
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'wasm-unsafe-eval'; worker-src 'self' blob:; img-src 'self' blob: data:; style-src 'self' 'unsafe-inline'; object-src 'none'; base-uri 'none'; frame-ancestors 'none'");
    require __DIR__ . '/views/app.php';
    return;
}

// ---- JSON API ---------------------------------------------------------------

function api(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function api_error(string $message, int $code = 422): never
{
    api(['error' => $message], $code);
}

if (!$me) {
    api_error('Please sign in again.', 401);
}
if ($me['role'] !== 'owner') {
    api_error('Only the shop owner can use the phone app.', 403);
}
if ($method === 'POST' && !hash_equals(csrf_token(), (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))) {
    api(['error' => 'Please try again.', 'csrf' => csrf_token()], 419);
}
$post = $method === 'POST';
$csrf = csrf_token();
$device = app_device();

/** Database times are UTC; the app shows South African time. */
function sa_time(?string $utc): ?string
{
    return $utc ? date('Y-m-d\TH:i:sP', strtotime($utc . ' UTC')) : null;
}

function app_order_row(array $o): array
{
    $items = order_items((int) $o['id']);
    return ['id' => (int) $o['id'], 'number' => $o['number'], 'name' => $o['name'], 'status' => $o['status'],
        'label' => ORDER_STATUSES[$o['status']], 'total' => money((int) $o['total_cents']), 'time' => sa_time($o['paid_at'] ?? $o['created_at']),
        'pieces' => array_sum(array_column($items, 'qty')), 'images' => array_slice(array_values(array_filter(array_column($items, 'image'))), 0, 3),
        'digital' => order_is_digital($items)];
}

function app_product_row(array $p): array
{
    return ['id' => (int) $p['id'], 'name' => $p['name'], 'price' => (int) $p['price_cents'], 'was' => (int) $p['regular_cents'],
        'stock' => $p['stock_qty'] === null ? null : (int) $p['stock_qty'], 'active' => (bool) $p['active'], 'image' => $p['image'] ?? null,
        'digital' => !empty($p['digital_file'])];
}

/** Description typed on the phone: plain text in, simple paragraphs out (and back again). */
function text_to_html(string $t): string
{
    $t = trim(str_replace("\r", '', mb_substr($t, 0, 4000)));
    return $t === '' ? '' : implode('', array_map(fn ($p) => '<p>' . str_replace("\n", '<br>', e(trim($p))) . '</p>', preg_split("/\n{2,}/", $t)));
}

function html_to_text(string $h): string
{
    $h = preg_replace(['#<br\s*/?>#i', '#</(p|ul|ol)>#i', '#</li>#i', '#<li>#i'], ["\n", "\n\n", "\n", '• '], $h);
    return trim(preg_replace("/\n{3,}/", "\n\n", html_entity_decode(strip_tags($h), ENT_QUOTES, 'UTF-8')));
}

function app_product(int $id): array
{
    $p = q('SELECT p.*, (SELECT path FROM product_images i WHERE i.product_id = p.id ORDER BY sort LIMIT 1) AS image FROM products p WHERE id = ?', [$id])->fetch()
        ?: api_error('That product no longer exists.', 404);
    return app_product_row($p) + [
        'slug' => $p['slug'], 'desc' => html_to_text($p['short_desc']), 'colours' => implode(', ', array_map(fn ($o) => $o . (option_left($p, $o) === null ? '' : ' ' . option_left($p, $o)), product_options($p))),
        'cats' => array_map('intval', q('SELECT category_id FROM product_categories WHERE product_id = ?', [$id])->fetchAll(PDO::FETCH_COLUMN)),
        'images' => q('SELECT id, path FROM product_images WHERE product_id = ? ORDER BY sort, id', [$id])->fetchAll(),
        'sold' => (int) q("SELECT COALESCE(SUM(oi.qty), 0) FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE oi.product_id = ? AND o.status NOT IN ('pending','cancelled')", [$id])->fetchColumn(),
        'special' => app_is_special($p['slug']),
    ];
}

/** Products that a shop page is built around (Mystery Scoop, Teachers Box, DIY): they can be hidden but not deleted. */
function app_is_special(string $slug): bool
{
    return str_contains(SPECIAL_SLUGS, "'$slug'");
}

const PROMO_STATUSES = ['todo', 'stock', 'promoting', 'done', 'skipped'];

function app_promos(string $where = '1', array $args = []): array
{
    return array_map(fn ($p) => ['id' => (int) $p['id'], 'day' => $p['day'], 'end' => $p['end_day'], 'start' => $p['start_day'], 'event' => $p['event'], 'type' => $p['type'],
        'idea' => $p['idea'], 'status' => $p['status'], 'unsure' => $p['checked'] === 'Not confirmed', 'notes' => $p['notes'], 'mine' => $p['mine']],
        q("SELECT * FROM promos WHERE $where ORDER BY day, id", $args)->fetchAll());
}

const EVENT_STATUSES = ['new', 'confirmed', 'done', 'cancelled'];

/** An event's invoice for the app, with the private link the customer gets. */
function app_invoice(array $i): array
{
    require_once __DIR__ . '/../shop.php';
    return ['number' => $i['number'], 'items' => json_decode($i['items'], true), 'total' => (int) $i['total_cents'], 'deposit' => (int) $i['deposit_cents'],
        'paid' => (int) $i['paid_cents'], 'note' => $i['note'], 'link' => site_url('/invoice/' . $i['number'] . '/?t=' . $i['token'])];
}

function app_events(string $where = '1', array $args = []): array
{
    $inv = [];
    foreach (q('SELECT * FROM event_invoices') as $i) {
        $inv[$i['event_id']] = app_invoice($i);
    }
    return array_map(fn ($e) => ['invoice' => $inv[$e['id']] ?? null, 'id' => (int) $e['id'], 'day' => $e['day'], 'time' => $e['time'], 'type' => $e['type'], 'name' => $e['name'], 'phone' => $e['phone'],
        'wa' => $e['phone'] !== '' ? wa_number($e['phone']) : '', 'email' => $e['email'], 'place' => $e['place'], 'people' => $e['people'] === null ? null : (int) $e['people'],
        'message' => $e['message'], 'status' => $e['status'], 'mine' => $e['mine'], 'own' => (bool) $e['own']],
        q("SELECT * FROM events WHERE $where ORDER BY day, time, id", $args)->fetchAll());
}

$id = (int) ($a[2] ?? 0);
$do = $a[3] ?? '';

switch ($a[1] ?? '') {

case 'me':
    $device = app_remember($me);
    $prefs = ['placed' => (bool) $device['n_placed'], 'paid' => (bool) $device['n_paid'], 'remind' => (bool) $device['n_remind'], 'promo' => (bool) $device['n_promo'], 'event' => (bool) $device['n_event']];
    api(['csrf' => $csrf, 'name' => $me['name'], 'owner' => $me['role'] === 'owner', 'push_key' => push_public_key(),
        'push_on' => $device['endpoint'] !== null, 'prefs' => $prefs,
        'cats' => array_map(fn ($c) => ['id' => (int) $c['id'], 'name' => $c['name']], q('SELECT id, name FROM categories WHERE active = 1 ORDER BY sort')->fetchAll())]);

case 'home':
    $send = orders_to_send();
    $one = fn (string $sql, array $args = []) => (int) q($sql, $args)->fetchColumn();
    $utc = fn (string $local) => gmdate('Y-m-d H:i:s', strtotime($local));
    $paidSince = "FROM orders WHERE status NOT IN ('pending','cancelled') AND paid_at >= ?";
    api([
        'send' => array_map('app_order_row', array_slice($send, 0, 20)), 'send_count' => count($send),
        'today' => money($one("SELECT COALESCE(SUM(total_cents), 0) $paidSince", [$utc('today')])),
        'today_orders' => $one("SELECT COUNT(*) $paidSince", [$utc('today')]),
        'month' => money($one("SELECT COALESCE(SUM(total_cents), 0) $paidSince", [$utc(date('Y-m-01'))])),
        'unpaid' => $one("SELECT COUNT(*) FROM orders WHERE status = 'pending' AND created_at >= ?", [$utc('-2 days')]),
        'out' => $one('SELECT COUNT(*) FROM products WHERE active = 1 AND stock_qty = 0'),
        'low' => array_map('app_product_row', q('SELECT p.*, (SELECT path FROM product_images i WHERE i.product_id = p.id ORDER BY sort LIMIT 1) AS image
            FROM products p WHERE active = 1 AND stock_qty BETWEEN 0 AND 1 ORDER BY stock_qty, updated_at DESC LIMIT 6')->fetchAll()),
        'event_new' => $one("SELECT COUNT(*) FROM events WHERE status = 'new'"),
        'events' => app_events("status IN ('new', 'confirmed') AND day BETWEEN ? AND ?", [date('Y-m-d'), date('Y-m-d', strtotime('+14 days'))]),
        'sandbox' => setting('payfast_mode', 'sandbox') !== 'live',
        'promos' => app_promos("start_day <= ? AND COALESCE(end_day, day) >= ? AND status NOT IN ('done', 'skipped')", [date('Y-m-d'), date('Y-m-d')]),
    ]);

case 'orders':
    if (!$id) {
        $where = match ($_GET['show'] ?? 'send') {
            'unpaid' => "status = 'pending'", 'sent' => "status IN ('shipped','completed')", 'cancelled' => "status = 'cancelled'", default => '1',
        };
        $args = [];
        if (($s = trim((string) ($_GET['q'] ?? ''))) !== '') {
            $where .= ' AND (number LIKE ? OR name LIKE ? OR email LIKE ? OR phone LIKE ?)';
            $args = array_fill(0, 4, "%$s%");
        }
        $rows = ($_GET['show'] ?? 'send') === 'send' && $s === '' ? orders_to_send()
            : q("SELECT * FROM orders WHERE $where ORDER BY id DESC LIMIT 100", $args)->fetchAll();
        api(['orders' => array_map('app_order_row', $rows)]);
    }
    $order = order_by_id($id) ?? api_error('That order was not found.', 404);
    $message = null;
    if ($post) {
        [$ok, $message] = change_order($order, $_POST, (int) $me['id']);
        $ok || api_error($message);
        $order = order_by_id($id);
    }
    api(['message' => $message, 'order' => app_order_row($order) + [
        'phone' => $order['phone'], 'wa' => wa_number($order['phone']), 'email' => $order['email'],
        'ship' => $order['shipping_name'], 'address' => order_address($order), 'note' => $order['customer_note'], 'tracking' => $order['tracking'],
        'payfast' => $order['payfast_id'], 'paid' => $order['paid_at'] !== null, 'placed_at' => sa_time($order['created_at']), 'paid_at' => sa_time($order['paid_at']),
        'subtotal' => money((int) $order['subtotal_cents']), 'discount' => $order['discount_cents'] ? money((int) $order['discount_cents']) : null,
        'shipping' => money((int) $order['shipping_cents']),
        'items' => array_map(fn ($i) => ['name' => $i['name'], 'qty' => (int) $i['qty'], 'image' => $i['image'], 'product' => $i['slug'] ? (int) $i['product_id'] : null,
            'line' => money($i['qty'] * $i['unit_cents'])], order_items($id)),
        'events' => array_map(fn ($e) => ['label' => ORDER_STATUSES[$e['status']] ?? $e['status'], 'note' => $e['note'], 'by' => $e['by_name'], 'emailed' => (bool) $e['emailed'], 'time' => sa_time($e['created_at'])],
            q('SELECT e.*, s.name AS by_name FROM order_events e LEFT JOIN staff s ON s.id = e.by_staff WHERE order_id = ? ORDER BY e.id DESC', [$id])->fetchAll()),
    ]]);

case 'calendar':                                           // the selling calendar: list, tick off, add, change, delete
    if (!$post) {
        api(['promos' => app_promos()]);
    }
    if ($id && !app_promos('id = ?', [$id])) {
        api_error('That date is no longer in the calendar.', 404);
    }
    if ($id && $do === 'delete') {
        q('DELETE FROM promos WHERE id = ?', [$id]);
        api(['deleted' => true]);
    }
    if (isset($_POST['status'])) {
        in_array($_POST['status'], PROMO_STATUSES, true) || api_error('Unknown status.');
        $id && q('UPDATE promos SET status = ? WHERE id = ?', [$_POST['status'], $id]);
    }
    if (isset($_POST['mine'])) {
        $id && q('UPDATE promos SET mine = ? WHERE id = ?', [mb_substr(trim((string) $_POST['mine']), 0, 2000), $id]);
    }
    if (isset($_POST['event'])) {
        $text = fn (string $k, int $max) => mb_substr(trim((string) ($_POST[$k] ?? '')), 0, $max);
        $date = fn (string $k) => ($d = DateTime::createFromFormat('!Y-m-d', $text($k, 10))) && $d->format('Y-m-d') === $text($k, 10) ? $text($k, 10) : null;
        [$event, $day, $start, $end] = [$text('event', 160), $date('day'), $date('start'), $date('end')];
        if (mb_strlen($event) < 2) api_error('Give it a name.');
        if (!$day) api_error('Choose the date.');
        if (!$start) api_error('Choose when to start promoting.');
        if ($start > $day) api_error('Start promoting on or before the date itself.');
        if ($end && $end < $day) api_error('The last day must be after the first day.');
        if (!$id) {
            q("INSERT INTO promos (day, start_day, event) VALUES (?, ?, '')", [$day, $start]);
            $id = (int) db()->lastInsertId();
        }
        // A moved date is one she chose herself, and it gets its reminder again.
        q("UPDATE promos SET reminded = CASE WHEN start_day = ? THEN reminded ELSE 0 END, checked = CASE WHEN day = ? THEN checked ELSE '' END, day = ?, start_day = ?, end_day = ?, event = ?, type = ?, idea = ? WHERE id = ?",
            [$start, $day, $day, $start, $end, $event, $text('type', 60), $text('idea', 1000), $id]);
    }
    $id || api_error('Give it a name.');
    api(['promo' => app_promos('id = ?', [$id])[0]]);

case 'events':                                             // events people booked us for: list, confirm, add, change, delete
    if (!$post) {
        api(['events' => app_events(), 'types' => array_keys(EVENT_TYPES), 'pay' => setting('invoice_pay')]);
    }
    if ($id && !app_events('id = ?', [$id])) {
        api_error('That event is no longer in the calendar.', 404);
    }
    if ($id && $do === 'invoice') {                        // make or change this event's invoice
        $items = [];
        foreach (array_slice((array) json_decode((string) ($_POST['items'] ?? ''), true), 0, 40) as $l) {
            $name = mb_substr(trim((string) ($l['name'] ?? '')), 0, 160);
            $typed = trim((string) ($l['price'] ?? ''));
            if ($name === '' && $typed === '') continue;   // a line she left open
            $qty = (string) ($l['qty'] ?? '');
            $unit = parse_rand($typed);
            if ($name === '') api_error('Say what each line is for.');
            if (!preg_match('/^[1-9]\d{0,3}$/', $qty)) api_error("How many of \"$name\"? Use a whole number.");
            if ($unit === null || $unit > 100000000) api_error("Enter the price of \"$name\", for example 180.");
            $items[] = ['name' => $name, 'qty' => (int) $qty, 'unit' => $unit];
        }
        $total = array_sum(array_map(fn ($l) => $l['qty'] * $l['unit'], $items));
        if (!$total) api_error('Add at least one line with a price.');
        $deposit = parse_rand($_POST['deposit'] ?? '');
        $paid = trim((string) ($_POST['paid'] ?? '')) === '' ? 0 : parse_rand($_POST['paid']);
        if ($deposit === null || $deposit * 4 < $total) api_error('The deposit must be at least 25% of the total: ' . money((int) ceil($total / 4)) . '.');
        if ($deposit > $total) api_error('The deposit is more than the total.');
        if ($paid === null) api_error('The amount received looks wrong.');
        if ($paid > $total) api_error('The amount received is more than the total.');
        set_setting('invoice_pay', mb_substr(trim((string) ($_POST['pay'] ?? '')), 0, 600));
        $row = [json_encode($items, JSON_UNESCAPED_UNICODE), $total, $deposit, $paid, mb_substr(trim((string) ($_POST['note'] ?? '')), 0, 1000), $id];
        db()->exec('BEGIN IMMEDIATE');
        if (!q("UPDATE event_invoices SET items = ?, total_cents = ?, deposit_cents = ?, paid_cents = ?, note = ?, updated_at = datetime('now') WHERE event_id = ?", $row)->rowCount()) {
            $no = (int) setting('next_event_invoice', '1001');
            set_setting('next_event_invoice', (string) ($no + 1));
            q('INSERT INTO event_invoices (items, total_cents, deposit_cents, paid_cents, note, event_id, number, token) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [...$row, "EV-$no", bin2hex(random_bytes(16))]);
        }
        db()->exec('COMMIT');
        api(['event' => app_events('id = ?', [$id])[0]]);
    }
    if ($id && $do === 'delete') {
        if (q('SELECT 1 FROM event_invoices WHERE event_id = ?', [$id])->fetchColumn()) {
            api_error('This event has an invoice, so it is kept for your records. Choose Cancel this event instead.');
        }
        q('DELETE FROM events WHERE id = ?', [$id]);
        api(['deleted' => true]);
    }
    if ($id && isset($_POST['status'])) {
        in_array($_POST['status'], EVENT_STATUSES, true) || api_error('Unknown status.');
        q('UPDATE events SET status = ? WHERE id = ?', [$_POST['status'], $id]);
    }
    if ($id && isset($_POST['mine'])) {
        q('UPDATE events SET mine = ? WHERE id = ?', [mb_substr(trim((string) $_POST['mine']), 0, 2000), $id]);
    }
    if (isset($_POST['type'])) {
        $text = fn (string $k, int $max) => mb_substr(trim((string) ($_POST[$k] ?? '')), 0, $max);
        $day = $text('day', 10);
        $d = DateTime::createFromFormat('!Y-m-d', $day);
        if ($text('type', 80) === '') api_error('What kind of event is it?');
        if (!$d || $d->format('Y-m-d') !== $day) api_error('Choose the date.');
        $own = (int) !empty($_POST['own']);                // her own Alora event, not one for a customer
        $name = $text('name', 120) === '' && $own ? 'Alora' : $text('name', 120);
        if (mb_strlen($name) < 2) api_error('Who is it for?');
        if ($text('time', 5) !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $text('time', 5))) api_error('The time looks wrong.');
        $row = [$day, $text('time', 5), $text('type', 80), $name, $text('phone', 30), $text('email', 160), $text('place', 200), ((int) $text('people', 5)) ?: null, $own];
        if ($id) {
            q('UPDATE events SET day = ?, time = ?, type = ?, name = ?, phone = ?, email = ?, place = ?, people = ?, own = ? WHERE id = ?', [...$row, $id]);
        } else {                                           // she put it in herself, so it is a real booking
            q("INSERT INTO events (day, time, type, name, phone, email, place, people, own, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'confirmed')", $row);
            $id = (int) db()->lastInsertId();
        }
    }
    $id || api_error('Choose the date.');
    api(['event' => app_events('id = ?', [$id])[0]]);

case 'products':
    if (!$id && !$post) {
        $where = [match ($_GET['show'] ?? 'active') {
            'hidden' => 'p.active = 0', 'low' => 'p.active = 1 AND p.stock_qty BETWEEN 0 AND 1', default => 'p.active = 1' }];
        $args = [];
        if (($s = trim((string) ($_GET['q'] ?? ''))) !== '') {
            $where = ['(p.name LIKE ? OR p.sku LIKE ?)'];  // a search looks through hidden products too
            $args = ["%$s%", "%$s%"];
        }
        if ($cat = (int) ($_GET['cat'] ?? 0)) {
            $where[] = 'p.id IN (SELECT product_id FROM product_categories WHERE category_id = ?)';
            $args[] = $cat;
        }
        $from = max(0, (int) ($_GET['from'] ?? 0));
        $rows = q('SELECT p.*, (SELECT path FROM product_images i WHERE i.product_id = p.id ORDER BY sort LIMIT 1) AS image
                   FROM products p WHERE ' . implode(' AND ', $where) . " ORDER BY p.id DESC LIMIT 41 OFFSET $from", $args)->fetchAll();
        api(['products' => array_map('app_product_row', array_slice($rows, 0, 40)), 'more' => count($rows) > 40]);
    }
    if (!$post) {
        api(['product' => app_product($id)]);
    }

    if ($do === '') {                                      // create (hidden until its photos are in) or save
        $old = $id ? app_product($id) : null;
        $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 160);
        $price = parse_rand($_POST['price'] ?? '');
        $was = parse_rand($_POST['was'] ?? '');
        $cats = array_filter(array_map('intval', explode(',', (string) ($_POST['cats'] ?? ''))));
        if (mb_strlen($name) < 2) api_error('Give the product a name.');
        if (!$price) api_error('Enter a price, for example 120 or 120,50.');
        if ($was !== null && $was <= $price) api_error('The old price must be higher than the new price, or left empty.');
        if (!$cats) api_error('Choose at least one category.');
        // Stock is only sent when it was changed on the phone, so a sale in the meantime is not undone.
        $stockRaw = $_POST['stock'] ?? null;
        if ($stockRaw !== null && $stockRaw !== '' && (!ctype_digit($stockRaw) || strlen($stockRaw) > 6)) api_error('Stock must be a whole number.');
        db()->beginTransaction();
        if (!$id) {
            $slug = unique_slug('products', slugify($name));
            q('INSERT INTO products (name, slug, price_cents, regular_cents, stock_qty, active) VALUES (?, ?, ?, ?, NULL, 0)', [$name, $slug, $price, $was ?? $price]);
            $id = (int) db()->lastInsertId();
            q('DELETE FROM redirects WHERE old_path = ?', ["/product/$slug/"]);   // an old forward must not hide the new product
        }
        q("UPDATE products SET name = ?, price_cents = ?, regular_cents = ?, updated_at = datetime('now') WHERE id = ?", [$name, $price, $was ?? $price, $id]);
        if ($stockRaw !== null) {
            q('UPDATE products SET stock_qty = ? WHERE id = ?', [$stockRaw === '' ? null : (int) $stockRaw, $id]);
        }
        if (isset($_POST['desc']) && (!$old || trim(str_replace("\r", '', $_POST['desc'])) !== $old['desc'])) {
            q('UPDATE products SET short_desc = ? WHERE id = ?', [text_to_html((string) $_POST['desc']), $id]);
        }
        if (isset($_POST['colours']) && $id && !app_is_special((string) q('SELECT slug FROM products WHERE id = ?', [$id])->fetchColumn())) {
            $counts = [];                                  // "Pink 2, Pink & blue 4" or just "Pink, Blue"
            foreach (array_slice(preg_split('/[,\n]/', (string) $_POST['colours']), 0, 30) as $c) {
                preg_match('/^(.*?)[\s:=x-]*(?:(?<=[\s:=x-])(\d{1,5}))?$/u', trim(str_replace('|', ' ', $c)), $m);
                if (!isset($m[2]) && preg_match('/^(\d{1,5})\s*x?\s*(?=\p{L}{3})(.+)$/iu', trim($c), $n)) $m = [$c, $n[2], $n[1]];   // "2Green", "2 x Green"
                $c = trim($m[1] ?? '');
                if ($c !== '') $counts[mb_strtoupper(mb_substr($c, 0, 1)) . mb_substr($c, 1, 39)] = isset($m[2]) && $m[2] !== '' ? (int) $m[2] : null;
            }
            $counted = array_filter($counts, 'is_int');
            q('UPDATE products SET options = ?, option_stock = ? WHERE id = ?', [$counts ? json_encode(array_map('strval', array_keys($counts)), JSON_UNESCAPED_UNICODE) : null,
                $counted ? json_encode($counts, JSON_UNESCAPED_UNICODE) : null, $id]);
            if ($counts && count($counted) === count($counts)) {
                q('UPDATE products SET stock_qty = ? WHERE id = ?', [array_sum($counted), $id]);   // the total follows the colours
            }
        }
        // Categories the app does not show (switched off in the admin) stay as they are.
        q('DELETE FROM product_categories WHERE product_id = ? AND category_id IN (SELECT id FROM categories WHERE active = 1)', [$id]);
        foreach ($cats as $c) {
            q('INSERT OR IGNORE INTO product_categories SELECT ?, id FROM categories WHERE id = ?', [$id, $c]);
        }
        db()->commit();
        api(['product' => app_product($id)]);
    }

    $p = app_product($id);
    if ($do === 'stock') {
        q('SELECT option_stock FROM products WHERE id = ?', [$id])->fetchColumn() && api_error('This product is counted per colour. Open it and change the numbers next to the colours.');
        if (isset($_POST['add'])) {
            q("UPDATE products SET stock_qty = MIN(999999, MAX(0, stock_qty + ?)), updated_at = datetime('now') WHERE id = ? AND stock_qty IS NOT NULL", [(int) $_POST['add'], $id]);
        } else {
            $n = (string) ($_POST['stock'] ?? '');
            if ($n !== '' && (!ctype_digit($n) || strlen($n) > 6)) api_error('Stock must be a whole number.');
            q("UPDATE products SET stock_qty = ?, updated_at = datetime('now') WHERE id = ?", [$n === '' ? null : (int) $n, $id]);
        }
    } elseif ($do === 'show' || $do === 'hide') {
        q("UPDATE products SET active = ?, updated_at = datetime('now') WHERE id = ?", [(int) ($do === 'show'), $id]);
    } elseif ($do === 'image-main') {
        q('UPDATE product_images SET sort = sort + 1 WHERE product_id = ?', [$id]);
        q('UPDATE product_images SET sort = 0 WHERE id = ? AND product_id = ?', [(int) ($_POST['image'] ?? 0), $id]);
    } elseif ($do === 'image-delete') {
        $img = q('SELECT * FROM product_images WHERE id = ? AND product_id = ?', [(int) ($_POST['image'] ?? 0), $id])->fetch();
        if ($img) {
            q('DELETE FROM product_images WHERE id = ?', [$img['id']]);
            app_drop_photo($img);
        }
    } elseif ($do === 'delete') {
        if ($p['special']) api_error('A page in the shop is built around this product, so it can only be hidden.');
        $in = q('SELECT p.name FROM bundle_items b JOIN products p ON p.id = b.bundle_id WHERE b.product_id = ?', [$id])->fetchAll(PDO::FETCH_COLUMN);
        if ($in) api_error('This product is part of ' . implode(', ', $in) . '. Take it out of there first, or hide it.');
        $images = q('SELECT * FROM product_images WHERE product_id = ?', [$id])->fetchAll();
        q('DELETE FROM products WHERE id = ?', [$id]);      // past orders keep the item's name and price
        array_map('app_drop_photo', $images);
        api(['deleted' => true]);
    } else {
        api_error('Unknown action.', 404);
    }
    api(['product' => app_product($id)]);

case 'upload':                                             // one photo in small pieces; the last piece finishes it
    $post || api_error('Unknown action.', 404);
    $p = app_product((int) ($_POST['product'] ?? 0));
    $key = (string) ($_POST['key'] ?? '');
    $at = (int) ($_POST['at'] ?? -1);
    $size = (int) ($_POST['size'] ?? 0);
    $f = $_FILES['part'] ?? null;
    if (!preg_match('/^[a-f0-9]{32}$/', $key) || $size < 1 || $size > 15 * 1024 * 1024 || !$f || $f['error'] !== UPLOAD_ERR_OK) {
        api_error('The photo did not arrive. Please try again.');
    }
    $dir = STORAGE . '/uploads/app';
    is_dir($dir) || mkdir($dir, 0750, true);
    foreach (glob("$dir/*.part") ?: [] as $old) {          // pieces of uploads that were never finished
        if (filemtime($old) < time() - 86400) @unlink($old);
    }
    $file = "$dir/{$me['id']}-{$p['id']}-$key.part";
    // This photo is already in (the phone did not hear our answer and asked again).
    if ($done = q('SELECT 1 FROM product_images WHERE product_id = ? AND path LIKE ?', [$p['id'], '%-' . substr($key, 0, 12) . '-%'])->fetchColumn()) {
        api(['done' => true, 'product' => app_product($p['id'])]);
    }
    $have = is_file($file) ? filesize($file) : 0;
    if ($at === 0) {
        $have = 0;
    }
    if ($at !== $have) {
        api(['at' => $have]);                              // tells the phone where to carry on
    }
    file_put_contents($file, file_get_contents($f['tmp_name']), $at === 0 ? 0 : FILE_APPEND);
    clearstatcache();
    $have = filesize($file);
    if ($have < $size) {
        api(['at' => $have]);
    }
    $r = save_upload(['error' => UPLOAD_ERR_OK, 'size' => $have, 'tmp_name' => $file, 'joined' => true], 'p/' . $p['slug'] . '-' . substr($key, 0, 12));
    if (is_string($r)) {
        @unlink($file);
        api_error($r);
    }
    [$path, $w, $h, $orig] = $r;
    q('INSERT INTO product_images (product_id, original, path, alt, width, height, sort)
       VALUES (?, ?, ?, ?, ?, ?, (SELECT COALESCE(MAX(sort), -1) + 1 FROM product_images WHERE product_id = ?))', [$p['id'], $orig, $path, $p['name'], $w, $h, $p['id']]);
    api(['done' => true, 'product' => app_product($p['id'])]);

case 'push':
    $post || api_error('Unknown action.', 404);
    $device = app_remember($me);
    if (($a[2] ?? '') === 'on') {
        [$url, $key, $auth] = array_map(fn ($k) => (string) ($_POST[$k] ?? ''), ['endpoint', 'p256dh', 'auth']);
        if (!push_endpoint_ok($url) || strlen($url) > 1000 || strlen(b64u_dec($key)) !== 65 || strlen(b64u_dec($auth)) !== 16) {
            api_error('This phone gave an address for notifications that the shop does not recognise.');
        }
        q('UPDATE app_devices SET endpoint = NULL WHERE endpoint = ?', [$url]);   // never two messages on one phone
        q('UPDATE app_devices SET endpoint = ?, p256dh = ?, auth = ? WHERE id = ?', [$url, $key, $auth, $device['id']]);
    } elseif (($a[2] ?? '') === 'off') {
        q('UPDATE app_devices SET endpoint = NULL WHERE id = ?', [$device['id']]);
    } elseif (($a[2] ?? '') === 'prefs') {
        q('UPDATE app_devices SET n_placed = ?, n_paid = ?, n_remind = ?, n_promo = ?, n_event = ? WHERE id = ?',
            [...array_map(fn ($k) => (int) !empty($_POST[$k]), ['placed', 'paid', 'remind', 'promo', 'event']), $device['id']]);
    } elseif (($a[2] ?? '') === 'test') {
        $device['endpoint'] || api_error('Switch notifications on first.');
        require_once __DIR__ . '/../payfast.php';
        // The newest real order, so she sees exactly what one looks like; a plain message when there are none yet.
        $o = q("SELECT * FROM orders WHERE status != 'pending' ORDER BY id DESC LIMIT 1")->fetch();
        $msg = $o ? order_message($o, 'paid') : ['title' => 'Alora notifications work', 'body' => 'New orders will show here with the items, customer and address.', 'image' => null, 'url' => '/admin/app/', 'wa' => null];
        $msg['title'] = 'TEST: ' . $msg['title'];
        $msg['tag'] = 'test';
        push_send([$device], $msg) || api_error('The test could not be sent. Switch notifications off and on again.');
    }
    api(['ok' => true]);

case 'devices':
    if ($post && $id) {
        q('DELETE FROM app_devices WHERE id = ? AND staff_id = ?', [$id, $me['id']]);
    }
    api(['devices' => array_map(fn ($d) => ['id' => (int) $d['id'], 'label' => $d['label'], 'push' => $d['endpoint'] !== null, 'seen' => sa_time($d['seen_at']),
        'this' => $device && (int) $d['id'] === (int) $device['id']], q('SELECT * FROM app_devices WHERE staff_id = ? ORDER BY seen_at DESC', [$me['id']])->fetchAll())]);
}
api_error('Unknown action.', 404);

/** Remove a deleted photo's public files: only photos added through the admin or app, and only when nothing else shows them. */
function app_drop_photo(array $img): void
{
    if (str_starts_with($img['original'], 'up-')
        && !q('SELECT 1 FROM product_images WHERE path = ? UNION SELECT 1 FROM categories WHERE image = ?', [$img['path'], $img['path']])->fetchColumn()) {
        delete_webp($img['path']);
    }
}
