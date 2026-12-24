<?php
/** Orders: list, detail with status changes (emails the customer), invoice and packing slip. */
$id = (int) ($parts[1] ?? 0);

if (!$id) {
    $status = array_key_exists($_GET['status'] ?? '', ORDER_STATUSES) ? $_GET['status'] : '';
    $search = trim((string) ($_GET['q'] ?? ''));
    $where = ["status != 'pending'"];
    $args = [];
    if ($status) {
        $where = ['status = ?'];
        $args[] = $status;
    }
    if ($search !== '') {
        $where[] = '(number LIKE ? OR name LIKE ? OR email LIKE ? OR phone LIKE ?)';
        array_push($args, ...array_fill(0, 4, "%$search%"));
    }
    $counts = q('SELECT status, COUNT(*) n FROM orders GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
    admin_view('orders', [
        'title' => 'Orders',
        'orders' => q('SELECT * FROM orders WHERE ' . implode(' AND ', $where) . ' ORDER BY id DESC LIMIT 300', $args)->fetchAll(),
        'status' => $status, 'search' => $search, 'counts' => $counts,
    ]);
    return;
}

$order = order_by_id($id) ?? not_found();

if (in_array($parts[2] ?? '', ['invoice', 'packing'], true)) {
    $doc = $parts[2];
    require __DIR__ . '/views/print.php';
    return;
}

if ($method === 'POST') {
    flash(change_order($order, $_POST, (int) $me['id'])[1]);
    redirect("/admin/orders/$id/");
}

admin_view('order', [
    'title' => 'Order ' . $order['number'],
    'order' => $order,
    'items' => order_items($id),
    'addr' => json_decode((string) $order['address_json'], true) ?: [],
    'events' => q('SELECT e.*, s.name AS by_name FROM order_events e LEFT JOIN staff s ON s.id = e.by_staff WHERE order_id = ? ORDER BY e.id', [$id])->fetchAll(),
]);
