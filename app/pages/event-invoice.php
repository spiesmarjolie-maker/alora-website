<?php
/** An event invoice. The customer opens it with the private link (?t=token) and can print it or save it as a PDF. */
$inv = q('SELECT i.*, e.day, e.time, e.type, e.name, e.phone, e.email, e.place, e.people, e.status FROM event_invoices i JOIN events e ON e.id = i.event_id WHERE i.number = ?', [$m[1]])->fetch();
if (!$inv || !hash_equals($inv['token'], (string) ($_GET['t'] ?? ''))) {
    not_found();
}
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
[$total, $deposit, $paid] = [(int) $inv['total_cents'], (int) $inv['deposit_cents'], (int) $inv['paid_cents']];
$left = $total - $paid;
$state = $inv['status'] === 'cancelled' ? 'Cancelled' : ($left <= 0 ? 'Paid in full' : ($paid >= $deposit ? 'Deposit received' : 'Not paid yet'));
require APP . '/views/event-invoice.php';
