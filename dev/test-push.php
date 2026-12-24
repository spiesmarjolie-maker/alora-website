<?php
/** Checks app/push.php against the worked example in RFC 8291 (appendix A), and the VAPID signature.
 *  php -c dev/php.ini dev/test-push.php   (on Windows set OPENSSL_CONF to PHP's extras/ssl/openssl.cnf; ALORA_DB to a copy) */
require __DIR__ . '/../app/db.php';
require __DIR__ . '/../app/push.php';
$ok = true;
$check = function (string $what, bool $pass) use (&$ok) { echo $pass ? 'PASS ' : 'FAIL ', $what, "\n"; $ok = $ok && $pass; };

// RFC 8291 example keys
$pub = b64u_dec('BP4z9KsN6nGRTbVYI_c7VJSPQTBtkgcy27mlmlMoZIIgDll6e3vCYLocInmYWAmS6TlzAC8wEqKK6PBru3jl7A8');
$priv = b64u_dec('yfWPiYE-n46HLnH0KqZOF1fJJU3MYrct3AELtAQ-oRw');
$der = hex2bin('30770201010420') . $priv . hex2bin('a00a06082a8648ce3d030107a144034200') . $pub;
$key = openssl_pkey_get_private("-----BEGIN EC PRIVATE KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END EC PRIVATE KEY-----\n");
$got = push_encrypt('When I grow up, I want to be a watermelon',
    b64u_dec('BCVxsr7N_eNgVRqvHtD0zTZsEc6-VV-JvLexhqUzORcxaOzi6-AYWXvTBHm4bjyPjs7Vd8pZGH6SRpkNtoIAiw4'),
    b64u_dec('BTBZMqHH6r4Tts7J_aSIgg'), [$key, $pub], b64u_dec('DGv6ra1nlYgDCS1FRnbzlw'));
$check('encryption matches RFC 8291', b64u($got) === 'DGv6ra1nlYgDCS1FRnbzlwAAEABBBP4z9KsN6nGRTbVYI_c7VJSPQTBtkgcy27mlmlMoZIIgDll6e3vCYLocInmYWAmS6TlzAC8wEqKK6PBru3jl7A_yl95bQpu6cVPTpK4Mqgkf1CXztLVBSt2Ks3oZwbuwXPXLWyouBWLVWGNWQexSgSxsj_Qulcy4a-fN');

$good = 0;
for ($i = 0; $i < 60; $i++) {                               // r or s is sometimes shorter than 32 bytes
    preg_match('/^vapid t=([^.]+\.[^.]+)\.([^,]+), k=(.+)$/', push_auth_header('https://fcm.googleapis.com/fcm/send/x'), $m);
    $int = fn ($n) => (ord(($n = ltrim($n, "\0"))[0]) > 127 ? "\0" : '') . $n;
    $sig = b64u_dec($m[2]);
    [$r, $s] = [$int(substr($sig, 0, 32)), $int(substr($sig, 32))];
    $body = "\x02" . chr(strlen($r)) . $r . "\x02" . chr(strlen($s)) . $s;
    $good += strlen($sig) === 64 && openssl_verify($m[1], "\x30" . chr(strlen($body)) . $body, openssl_pkey_get_details(push_vapid())['key'], OPENSSL_ALGO_SHA256) === 1;
}
$check("VAPID signature valid ($good of 60)", $good === 60);
foreach (['https://fcm.googleapis.com/fcm/send/a' => true, 'https://evil.com/fcm.googleapis.com' => false, 'http://fcm.googleapis.com/a' => false,
    'https://fcm.googleapis.com.evil.com/a' => false, 'https://localhost/a' => false, 'https://fcm.googleapis.com:8443/a' => false] as $u => $want) {
    $check(($want ? 'allows ' : 'refuses ') . $u, push_endpoint_ok($u) === $want);
}
exit($ok ? 0 : 1);
