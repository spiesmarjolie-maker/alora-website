<?php
// Book us for an event: the shopper sends a request, it shows up in the Events calendar of the phone app, and we answer with a price.
$v = array_map(fn ($max) => '', $fields = ['type' => 80, 'day' => 10, 'time' => 5, 'people' => 4, 'place' => 200, 'name' => 120, 'phone' => 30, 'email' => 160, 'message' => 1500]);
$errors = [];
$first = date('Y-m-d', strtotime('+1 day'));

if ($method === 'POST') {
    csrf_check();
    foreach ($fields as $k => $max) {
        $v[$k] = mb_substr(trim(is_string($_POST[$k] ?? null) ? $_POST[$k] : ''), 0, $max);
    }
    $d = DateTime::createFromFormat('!Y-m-d', $v['day']);
    if (!isset(EVENT_TYPES[$v['type']])) $errors['type'] = 'Please choose what kind of event it is.';
    if (!$d || $d->format('Y-m-d') !== $v['day']) $errors['day'] = 'Please choose a date.';
    elseif ($v['day'] < $first) $errors['day'] = 'Please choose a date from tomorrow on.';
    elseif ($v['day'] > date('Y-m-d', strtotime('+2 years'))) $errors['day'] = 'That is too far ahead. Please choose a date within two years.';
    if ($v['time'] !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v['time'])) $errors['time'] = 'Please choose a time, or leave it empty.';
    if ($v['people'] !== '' && (!ctype_digit($v['people']) || (int) $v['people'] < 1)) $errors['people'] = 'Please enter a number, for example 12.';
    if (mb_strlen($v['place']) < 2) $errors['place'] = 'Please tell us your venue, or the town or suburb.';
    if (mb_strlen($v['name']) < 2) $errors['name'] = 'Please enter your name.';
    if (!preg_match('/^(\+?27|0)\d{9}$/', preg_replace('/[\s()-]/', '', $v['phone']))) $errors['phone'] = 'Please enter a South African phone number, for example 082 123 4567.';
    if ($v['email'] !== '' && !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'That email address looks wrong.';

    if (!$errors) {
        $trap = ($_POST['website'] ?? '') !== '';          // people never see this field, only robots fill it in
        $sent = array_filter($_SESSION['events_sent'] ?? [], fn ($t) => $t > time() - 3600);
        $busy = (int) q("SELECT COUNT(*) FROM events WHERE status = 'new' AND created_at > datetime('now', '-1 hour')")->fetchColumn() >= 30;
        if (count($sent) >= 4 || $busy) {
            $errors['form'] = 'We have received a lot of requests just now. Please send this one on WhatsApp.';
        } else {
            if (!$trap) {
                q('INSERT INTO events (day, time, type, name, phone, email, place, people, message) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [$v['day'], $v['time'], $v['type'], $v['name'], $v['phone'], $v['email'], $v['place'], $v['people'] === '' ? null : (int) $v['people'], $v['message']]);
                $ev = ['id' => (int) db()->lastInsertId(), 'people' => (int) $v['people']] + $v;
                notify_event($ev);
                after_response(function () use ($ev) {
                    if ($to = setting('orders_to') ?: setting('email')) {
                        send_mail($to, "Event request: {$ev['type']} on " . date('j F Y', strtotime($ev['day'])), email_html('event', ['ev' => $ev]), $ev['email'] ?: null);
                    }
                });
            }
            $_SESSION['events_sent'] = [...$sent, time()];
            $_SESSION['event_done'] = ['type' => $v['type'], 'day' => $v['day'], 'name' => $v['name']];
            redirect('/events/?sent=1');
        }
    }
}

$done = isset($_GET['sent']) ? ($_SESSION['event_done'] ?? null) : null;
if (!$done && !$v['type'] && isset(EVENT_TYPES[$_GET['type'] ?? ''])) $v['type'] = $_GET['type'];
view('events', [
    'title' => 'Book an event',
    'description' => 'Book Alora for a Sip and Paint, a kids\' paint party, a bridal or baby shower and more. Tell us your date and place and we send you a price.',
    'waAbout' => 'booking an event',
    'v' => $v, 'errors' => $errors, 'first' => $first, 'done' => $done,
]);
