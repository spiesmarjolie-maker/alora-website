<?php /** @var array $inv @var int $total @var int $deposit @var int $paid @var int $left @var string $state */ ?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>Invoice <?= e($inv['number']) ?> · Alora</title>
<link rel="icon" href="<?= asset('img/icon.png') ?>">
<style>
  @font-face { font-family: Cormorant; src: url(/assets/fonts/cormorant-500.woff2); } @font-face { font-family: Jost; src: url(/assets/fonts/jost-400.woff2); } @font-face { font-family: Jost; font-weight: 600; src: url(/assets/fonts/jost-600.woff2); }
  * { box-sizing: border-box; } body { font: 16px/1.55 Jost, Helvetica, Arial, sans-serif; color: #1a1612; background: #f8f4ec; margin: 0; padding: 20px 14px 40px; }
  main { max-width: 780px; margin: 0 auto; background: #fff; padding: clamp(20px, 5vw, 48px); border-radius: 14px; }
  .top { display: flex; flex-wrap: wrap; gap: 16px 30px; justify-content: space-between; border-bottom: 2px solid #c6a15b; padding-bottom: 20px; }
  .top img { width: 150px; height: auto; display: block; margin-bottom: 8px; } h1 { font: 500 2.2rem/1.1 Cormorant, Georgia, serif; margin: 0 0 4px; } h2 { font: 500 1.35rem/1.2 Cormorant, Georgia, serif; margin: 0 0 4px; }
  .cols { display: flex; flex-wrap: wrap; gap: 20px 40px; margin: 24px 0 8px; } .cols div { flex: 1 1 220px; overflow-wrap: anywhere; } .muted { color: #6b604f; } a { color: #7a5c2c; }
  table { width: 100%; border-collapse: collapse; margin: 18px 0; } th, td { text-align: left; vertical-align: top; padding: 10px 6px; border-bottom: 1px solid #e6dcc8; overflow-wrap: anywhere; } .r { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
  .sum { width: min(100%, 360px); margin-left: auto; } .big td { font-weight: 600; font-size: 1.12rem; border-top: 2px solid #1a1612; border-bottom: 0; }
  .tag { display: inline-block; padding: 2px 12px; border-radius: 6px; background: #f3e2bd; color: #5e4310; } .tag.ok { background: #dcead9; color: #2c5434; } .box { background: #f8f4ec; border-radius: 10px; padding: 16px 18px; margin: 18px 0; white-space: pre-line; } .box h2 { white-space: normal; }
  button { font: inherit; padding: 12px 24px; border-radius: 99px; border: 0; background: #1a1612; color: #fff; cursor: pointer; } .print { max-width: 780px; margin: 0 auto 16px; }
  @media (max-width: 520px) { .unit { display: none; } } @media print { .print { display: none; } body { background: #fff; padding: 0; } main { padding: 0; } .box { border: 1px solid #e6dcc8; } }
</style></head>
<body>
<p class="print"><button type="button" onclick="print()">Print or save as PDF</button></p>
<main>
  <div class="top">
    <div><img src="<?= asset('img/alora-logo.webp') ?>" alt="Alora"><span class="muted"><?= e(setting('email')) ?><br><?= e(setting('phone')) ?></span></div>
    <div><h1>Invoice</h1><?= e($inv['number']) ?><br><?= e(date('j F Y', strtotime($inv['created_at'] . ' UTC'))) ?><br><span class="tag<?= $paid >= $deposit && $inv['status'] !== 'cancelled' ? ' ok' : '' ?>"><?= $state ?></span></div>
  </div>
  <div class="cols">
    <div><h2>For</h2><?= e($inv['name']) ?><?= $inv['phone'] !== '' ? '<br>' . e($inv['phone']) : '' ?><?= $inv['email'] !== '' ? '<br>' . e($inv['email']) : '' ?></div>
    <div><h2>Event</h2><?= e($inv['type']) ?><br><?= e(date('l j F Y', strtotime($inv['day']))) ?><?= $inv['time'] !== '' ? ' at ' . e($inv['time']) : '' ?><?= $inv['place'] !== '' ? '<br>' . e($inv['place']) : '' ?><?= $inv['people'] ? '<br>' . (int) $inv['people'] . ' people' : '' ?></div>
  </div>
  <table>
    <tr><th>What it is for</th><th class="r">How many</th><th class="r unit">Price each</th><th class="r">Total</th></tr>
    <?php foreach (json_decode($inv['items'], true) as $l): ?>
    <tr><td><?= e($l['name']) ?></td><td class="r"><?= (int) $l['qty'] ?></td><td class="r unit"><?= money((int) $l['unit']) ?></td><td class="r"><?= money($l['qty'] * $l['unit']) ?></td></tr>
    <?php endforeach ?>
  </table>
  <table class="sum">
    <tr><td>Total</td><td class="r"><?= money($total) ?></td></tr>
    <?php if ($paid < $deposit): ?><tr><td>Deposit to book your date</td><td class="r"><?= money($deposit) ?></td></tr><?php endif ?>
    <?php if ($paid): ?><tr><td>Received, thank you</td><td class="r"><?= money($paid) ?></td></tr><?php endif ?>
    <tr class="big"><td><?= $left > 0 ? 'Still to pay' : 'Paid in full' ?></td><td class="r"><?= money(max(0, $left)) ?></td></tr>
  </table>
  <?php if ($inv['note'] !== ''): ?><div class="box"><h2>Good to know</h2><?= e($inv['note']) ?></div><?php endif ?>
  <?php if ($left > 0 && $inv['status'] !== 'cancelled'): ?><div class="box"><h2>How to pay</h2><?= e(setting('invoice_pay') ?: 'We will send you the payment details on WhatsApp.') ?>


Please use <?= e($inv['number']) ?> as your payment reference.</div><?php endif ?>
  <p class="muted">The deposit is non-refundable if you cancel. You can move to another date that is open on our calendar. The venue is not part of this price. Our full <a href="/terms/">terms &amp; conditions</a> apply.</p>
</main>
</body></html>
