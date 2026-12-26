<?php
require_once __DIR__ . '/../shop.php';
require_once __DIR__ . '/../payfast.php';
// The bag. POST actions: add, set (quantity), remove. Answers JSON to fetch() calls, redirects otherwise.
if ($method === 'POST') {
    csrf_check();
    // Lines in the bag post their key ("id" or "id|Colour"); add-to-bag posts id (+ option for a colour).
    if (($key = (string) ($_POST['key'] ?? '')) !== '') {
        [$id, $opt] = bag_key_parts($key);
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $opt = trim((string) ($_POST['option'] ?? '')) ?: null;
        if (is_string($_POST['language'] ?? null) && is_string($_POST['genre'] ?? null) && is_string($_POST['colour'] ?? null)) $opt = "{$_POST['genre']}, {$_POST['language']}, {$_POST['colour']}";   // Blind Date with a Book
    }
    $p = q('SELECT id, slug, name, stock_qty, options, option_stock, digital_file FROM products WHERE id = ? AND active = 1 AND price_cents > 0', [$id])->fetch();
    $bag = bag();
    $msg = null;
    if ($p && ($opts = product_options($p)) && !in_array($opt, $opts, true)) {
        $msg = "Please choose an option for {$p['name']} first.";
        $p = null;
    } elseif ($p && !$opts) {
        $opt = null;
    }
    if ($p) {
        $id = $opt === null ? $id : "$id|$opt";
        $other = 0;                                        // the same product in other colours shares the stock
        foreach ($bag as $k => $q) {
            if ((string) $k !== (string) $id && bag_key_parts($k)[0] === (int) $p['id']) {
                $other += $q;
            }
        }
        $max = $p['digital_file'] ? 1 : ($p['stock_qty'] === null ? 99 : max(0, (int) $p['stock_qty'] - $other));
        if (($left = option_left($p, $opt)) !== null) {
            $max = min($max, $left);
        }
        if ($opt !== null) {
            $p['name'] .= ' – ' . $opt;
        }
        $want = match ($_POST['action'] ?? 'add') {
            'set' => (int) $_POST['qty'],
            'remove' => 0,
            default => ($bag[$id] ?? 0) + max(1, (int) ($_POST['qty'] ?? 1)),
        };
        $qty = max(0, min($want, $max));
        if ($qty) {
            $bag[$id] = $qty;
        } else {
            unset($bag[$id]);
        }
        $_SESSION['bag'] = $bag;
        // The customer's own picture for products we print (cookies): noted with the order.
        if ($qty && ($_POST['action'] ?? 'add') === 'add' && in_array($p['slug'], PICTURE_PRODUCTS, true)) {
            [$pic, $bad] = save_customer_picture($_FILES['picture'] ?? null);
            $_SESSION['pictures'][$p['slug']][] = strtoupper($p['name']) . ': ' . ($pic ? 'own black and white picture to print on the cookies, picture /admin/uploads/' . $pic : 'one of the Alora designs') . '.';
            if ($bad) {
                flash($bad . ' The cookie box is in your bag; you can also send the picture on WhatsApp.');
                redirect('/bag/');
            }
        }
        $msg = $want > $max && !$max ? "{$p['name']} is sold out."
            : ($want > $max && $p['digital_file'] ? "{$p['name']} is a download: one copy is all you need."
            : ($want > $max ? "Only $max of {$p['name']} available." : ($qty ? "{$p['name']} is in your bag." : "{$p['name']} removed.")));
    }
    if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
        header('Content-Type: application/json');
        echo json_encode(['count' => bag_count(), 'message' => $msg ?? 'That item is no longer available.']);
        exit;
    }
    flash($msg);
    redirect('/bag/');
}

$lines = bag_lines();
view('bag', [
    'title' => 'Your bag',
    'lines' => $lines,
    'subtotal' => array_sum(array_column($lines, 'line_cents')),
    'digitalOnly' => bag_is_digital($lines),
    'payOpen' => pf_open(),
    'shipping' => q('SELECT * FROM shipping_methods WHERE active = 1 ORDER BY sort')->fetchAll(),
]);
