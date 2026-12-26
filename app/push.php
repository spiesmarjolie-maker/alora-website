<?php
declare(strict_types=1);
/**
 * Phone notifications for the Alora app (Web Push: RFC 8291 encryption + RFC 8292 VAPID), no outside library.
 * The message is encrypted for one phone, so Google only passes on a sealed envelope.
 * Nothing in here may ever break an order or a payment: notify_*() catch and log everything.
 */

const PUSH_HOSTS = '/(^|\.)(fcm\.googleapis\.com|push\.services\.mozilla\.com|notify\.windows\.com|push\.apple\.com)$/';

function b64u(string $s): string
{
    return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
}

function b64u_dec(string $s): string
{
    return (string) base64_decode(strtr($s, '-_', '+/'));
}

/** Only real push services: the address comes from the phone, and the server will connect to it. */
function push_endpoint_ok(string $url): bool
{
    $u = parse_url($url);
    return ($u['scheme'] ?? '') === 'https' && !isset($u['port']) && !isset($u['user']) && preg_match(PUSH_HOSTS, $u['host'] ?? '') === 1;
}

/** A fresh P-256 key: [OpenSSL key, 65-byte public point]. */
function push_new_key(): array
{
    $key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
    if (!$key) {
        throw new RuntimeException('openssl could not make a key: ' . openssl_error_string());
    }
    return [$key, push_point($key)];
}

function push_point(OpenSSLAsymmetricKey $key): string
{
    $ec = openssl_pkey_get_details($key)['ec'];
    return "\x04" . str_pad($ec['x'], 32, "\0", STR_PAD_LEFT) . str_pad($ec['y'], 32, "\0", STR_PAD_LEFT);
}

/** The shop's own signing key, made once and kept in settings. */
function push_vapid(): OpenSSLAsymmetricKey
{
    if (!setting('push_vapid_key')) {
        [$key] = push_new_key();
        openssl_pkey_export($key, $pem);
        q('INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)', ['push_vapid_key', $pem]);   // two requests at once: first one wins
    }
    return openssl_pkey_get_private(setting('push_vapid_key'));
}

function push_public_key(): string
{
    return b64u(push_point(push_vapid()));
}

/** Encrypt for one phone (aes128gcm, a single record). $as and $salt are only passed by the test. */
function push_encrypt(string $plain, string $uaPublic, string $auth, ?array $as = null, ?string $salt = null): string
{
    [$asKey, $asPublic] = $as ?? push_new_key();
    $salt ??= random_bytes(16);
    $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $uaPublic;
    $peer = openssl_pkey_get_public("-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n");
    $shared = $peer ? openssl_pkey_derive($peer, $asKey, 32) : false;
    if (!$shared) {
        throw new RuntimeException('bad phone key');
    }
    $ikm = hash_hkdf('sha256', $shared, 32, "WebPush: info\0" . $uaPublic . $asPublic, $auth);
    $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
    $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);
    $body = openssl_encrypt($plain . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag);
    return $salt . pack('N', 4096) . chr(65) . $asPublic . $body . $tag;
}

/** "Authorization" header that proves the message is from this shop. */
function push_auth_header(string $endpoint): string
{
    $u = parse_url($endpoint);
    $jwt = b64u('{"typ":"JWT","alg":"ES256"}') . '.' . b64u(json_encode([
        'aud' => $u['scheme'] . '://' . $u['host'], 'exp' => time() + 12 * 3600,
        'sub' => 'mailto:' . (setting('email') ?: 'hello@helloalora.co.za'),
    ], JSON_UNESCAPED_SLASHES));
    openssl_sign($jwt, $der, push_vapid(), OPENSSL_ALGO_SHA256);
    // DER (30 len 02 len r 02 len s) to the plain 64-byte r|s that JWT wants.
    $rl = ord($der[3]);
    $r = substr($der, 4, $rl);
    $s = substr($der, 6 + $rl);
    $sig = implode('', array_map(fn ($n) => str_pad(ltrim($n, "\0"), 32, "\0", STR_PAD_LEFT), [$r, $s]));
    return 'vapid t=' . $jwt . '.' . b64u($sig) . ', k=' . push_public_key();
}

/** Send to these phones (rows of app_devices) at the same time. Returns how many the push service accepted. */
function push_send(array $devices, array $message): int
{
    $json = json_encode($message, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    $multi = curl_multi_init();
    $calls = [];
    foreach ($devices as $d) {
        try {
            $body = push_encrypt($json, b64u_dec($d['p256dh']), b64u_dec($d['auth']));
            $c = curl_init($d['endpoint']);
            curl_setopt_array($c, [
                CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 6, CURLOPT_TIMEOUT => 12, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
                CURLOPT_HTTPHEADER => ['Content-Type: application/octet-stream', 'Content-Encoding: aes128gcm',
                    'TTL: 259200', 'Urgency: high', 'Authorization: ' . push_auth_header($d['endpoint'])],
            ]);
            curl_multi_add_handle($multi, $c);
            $calls[] = [$c, $d];
        } catch (Throwable $e) {
            error_log('Alora push, phone ' . $d['id'] . ': ' . $e->getMessage());
        }
    }
    do {
        $state = curl_multi_exec($multi, $running);
        if ($running) {
            curl_multi_select($multi, 1.0);
        }
    } while ($running && $state === CURLM_OK);
    $ok = 0;
    foreach ($calls as [$c, $d]) {
        $code = curl_getinfo($c, CURLINFO_RESPONSE_CODE);
        if ($code >= 200 && $code < 300) {
            $ok++;
        } elseif ($code === 404 || $code === 410) {        // app removed or notifications switched off on that phone
            q('UPDATE app_devices SET endpoint = NULL WHERE id = ?', [$d['id']]);
        } else {
            error_log("Alora push, phone {$d['id']}: HTTP $code " . curl_error($c) . ' ' . substr((string) curl_multi_getcontent($c), 0, 200));
        }
    }
    return $ok;
}

/** The owner's phones that want this kind of message: n_placed, n_paid, n_remind, n_promo or n_event. Customer details never go to anyone else. */
function push_devices(string $want): array
{
    return q("SELECT d.* FROM app_devices d JOIN staff s ON s.id = d.staff_id AND s.role = 'owner' WHERE d.endpoint IS NOT NULL AND d.$want = 1")->fetchAll();
}

/** Run after the page has gone to the customer, so nobody waits for a notification. */
function after_response(callable $fn): void
{
    register_shutdown_function(function () use ($fn) {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }
        try {
            $fn();
        } catch (Throwable $e) {
            error_log('Alora push: ' . $e->getMessage());
        }
    });
}

function order_address(array $order): string
{
    $a = json_decode((string) $order['address_json'], true) ?: [];
    return implode(', ', array_filter([isset($a['locker']) ? 'Locker: ' . $a['locker'] : '', $a['street'] ?? '', $a['suburb'] ?? '',
        trim(($a['city'] ?? '') . ' ' . ($a['postcode'] ?? '')), $a['province'] ?? '']));
}

/** 0821234567 or +27 82... to the form wa.me wants. */
function wa_number(string $phone): string
{
    return preg_replace('/^0/', '27', preg_replace('/\D/', '', $phone));
}

/** One wide picture with up to four of the ordered items side by side on ivory. Shows products only, never customer details. */
function order_picture(array $items): ?string
{
    $paths = array_slice(array_values(array_unique(array_filter(array_column($items, 'image')))), 0, 4);
    $files = array_values(array_filter(array_map(fn ($p) => PUBLIC_DIR . "/media/$p-600.webp", $paths), 'is_file'));
    if (!$files) {
        return null;
    }
    $name = 'push/' . md5(implode('|', $files)) . '.jpg';
    $out = PUBLIC_DIR . '/media/' . $name;
    if (!is_file($out)) {
        [$w, $h] = [1000, 500];
        $im = imagecreatetruecolor($w, $h);
        imagefill($im, 0, 0, imagecolorallocate($im, 248, 244, 236));
        $cell = intdiv($w, count($files));
        foreach ($files as $i => $f) {
            if (!($src = @imagecreatefromwebp($f))) {
                continue;
            }
            [$sw, $sh] = [imagesx($src), imagesy($src)];
            $k = min(($cell - 12) / $sw, $h / $sh);
            [$tw, $th] = [(int) ($sw * $k), (int) ($sh * $k)];
            imagecopyresampled($im, $src, $i * $cell + intdiv($cell - $tw, 2), intdiv($h - $th, 2), 0, 0, $tw, $th, $sw, $sh);
        }
        @mkdir(dirname($out), 0775, true);
        imagejpeg($im, $out, 84);
    }
    return '/media/' . $name;
}

/** The notification for one order. $kind: 'placed' (not paid yet) or 'paid'. */
function order_message(array $order, string $kind): array
{
    $items = order_items((int) $order['id']);
    $digital = order_is_digital($items);
    $paid = $kind === 'paid';
    $list = implode(', ', array_map(fn ($i) => $i['qty'] . ' × ' . $i['name'], array_slice($items, 0, 12)))
        . (count($items) > 12 ? ' and ' . (count($items) - 12) . ' more' : '');
    $lines = [
        $paid ? 'Payment received' . (pf_sandbox() ? ' (TEST, no real money)' : '') . ($digital ? '. PDF sent, nothing to post.' : '. Pack and send out.')
              : 'Payment not received yet',
        mb_strimwidth($list, 0, 420, '…'),
        $order['name'] . ', ' . $order['phone'],
        $order['shipping_name'] . ($digital ? '' : ': ' . order_address($order)),
    ];
    if (trim($order['customer_note']) !== '') {
        $lines[] = 'Note: ' . mb_strimwidth(preg_replace('/\s+/', ' ', $order['customer_note']), 0, 220, '…');
    }
    return [
        'title' => ($paid ? 'PAID ' : 'New order ') . $order['number'] . ', ' . money((int) $order['total_cents']),
        'body' => mb_strcut(implode("\n", $lines), 0, 2400, 'UTF-8'),
        'image' => order_picture($items),
        'tag' => 'order-' . $order['id'],                  // "paid" takes the place of "new order" for the same order
        'url' => '/admin/app/#/orders/' . (int) $order['id'],
        'wa' => wa_number($order['phone']),
    ];
}

function notify_order(int $orderId, string $kind): void
{
    after_response(function () use ($orderId, $kind) {
        require_once __DIR__ . '/payfast.php';
        $order = order_by_id($orderId);
        $devices = push_devices($kind === 'paid' ? 'n_paid' : 'n_placed');
        if ($order && $devices && ($kind === 'paid' || $order['status'] === 'pending')) {
            push_send($devices, order_message($order, $kind));
        }
    });
}

/** Paid orders with something to post that has not gone out yet, oldest first. */
function orders_to_send(): array
{
    return q("SELECT * FROM orders o WHERE status IN ('paid', 'packed') AND EXISTS (
                SELECT 1 FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id
                WHERE oi.order_id = o.id AND COALESCE(p.digital_file, '') = '') ORDER BY paid_at")->fetchAll();
}

/** Once a day from 08:00: what still has to be sent out, and which promotions start. Started by the first visit to the shop, so no cron job is needed. */
function daily_reminder(): void
{
    $today = date('Y-m-d');
    if ((int) date('G') < 8 || setting('push_reminded', '') === $today) {
        return;
    }
    q("INSERT OR IGNORE INTO settings (key, value) VALUES ('push_reminded', '')");
    if (!q("UPDATE settings SET value = ? WHERE key = 'push_reminded' AND value != ?", [$today, $today])->rowCount()) {
        return;                                            // another visit was first
    }
    after_response(function () {
        $orders = orders_to_send();
        $devices = push_devices('n_remind');
        if ($orders && $devices) {
            push_send($devices, reminder_message($orders));
        }
        $promos = promos_to_start();
        $devices = push_devices('n_promo');
        if ($promos && $devices && push_send($devices, promo_message($promos))) {   // not delivered: tried again tomorrow
            q('UPDATE promos SET reminded = 1 WHERE id IN (' . implode(',', array_map('intval', array_column($promos, 'id'))) . ')');
        }
    });
}

/** Promotions that must start now (or should have), were not reminded of yet, and are not over. */
function promos_to_start(): array
{
    return q("SELECT * FROM promos WHERE start_day <= ? AND COALESCE(end_day, day) >= ? AND status IN ('todo', 'stock') AND reminded = 0 ORDER BY day, id",
        [date('Y-m-d'), date('Y-m-d')])->fetchAll();
}

function promo_message(array $promos): array
{
    $n = count($promos);
    $lines = array_map(fn ($p) => $p['event'] . ' (' . date('D j M', strtotime($p['day'])) . ')' . ($p['idea'] !== '' ? ': ' . mb_strimwidth($p['idea'], 0, $n === 1 ? 400 : 110, '…') : ''),
        array_slice($promos, 0, 6));
    return ['title' => $n === 1 ? 'Start promoting: ' . $promos[0]['event'] : "$n promotions to start", 'body' => implode("\n", $lines) . ($n > 6 ? "\nand " . ($n - 6) . ' more' : ''),
        'image' => null, 'tag' => 'promo', 'url' => '/admin/app/#/calendar', 'wa' => null];
}

/** Somebody asks us to host an event. */
function notify_event(array $ev): void
{
    after_response(function () use ($ev) {
        if ($devices = push_devices('n_event')) {
            $lines = [date('D j M Y', strtotime($ev['day'])) . ($ev['time'] !== '' ? ' at ' . $ev['time'] : ''), $ev['name'] . ', ' . $ev['phone'],
                $ev['place'] . ($ev['people'] ? ', about ' . $ev['people'] . ' people' : ''), mb_strimwidth(preg_replace('/\s+/', ' ', $ev['message']), 0, 300, '…')];
            push_send($devices, ['title' => 'Event request: ' . $ev['type'], 'body' => implode("\n", array_filter($lines)), 'image' => null,
                'tag' => 'event-' . $ev['id'], 'url' => '/admin/app/#/events', 'wa' => wa_number($ev['phone'])]);
        }
    });
}

function reminder_message(array $orders): array
{
    $n = count($orders);
    $lines = array_map(function ($o) {
        $days = (int) floor((time() - strtotime($o['paid_at'] . ' UTC')) / 86400);
        return $o['number'] . ', ' . $o['name'] . ($o['status'] === 'packed' ? ', packed' : '') . ', paid ' . ($days < 1 ? 'today' : ($days === 1 ? '1 day ago' : "$days days ago"));
    }, array_slice($orders, 0, 8));
    return ['title' => $n === 1 ? '1 order to send out' : "$n orders to send out", 'body' => implode("\n", $lines) . ($n > 8 ? "\nand " . ($n - 8) . ' more' : ''),
        'image' => null, 'tag' => 'reminder', 'url' => '/admin/app/#/orders', 'wa' => null];
}
