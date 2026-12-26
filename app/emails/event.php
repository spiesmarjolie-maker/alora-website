<?php /** Email to the shop: somebody asks us to host an event. @var array $ev */ ?>
<h1 style="font-family:Georgia,'Times New Roman',serif;font-weight:normal;font-size:24px;margin:0 0 12px;">New event request</h1>
<p style="margin:0 0 16px;"><strong><?= e($ev['type']) ?></strong> on <?= e(date('l j F Y', strtotime($ev['day']))) ?><?= $ev['time'] !== '' ? ' at ' . e($ev['time']) : '' ?></p>
<p style="margin:0 0 6px;"><strong>Customer:</strong> <?= e(implode(', ', array_filter([$ev['name'], $ev['phone'], $ev['email']]))) ?></p>
<p style="margin:0 0 6px;"><strong>Place:</strong> <?= e($ev['place']) ?></p>
<?php if ($ev['people']): ?><p style="margin:0 0 6px;"><strong>People:</strong> <?= (int) $ev['people'] ?></p><?php endif ?>
<?php if ($ev['message'] !== ''): ?><p style="margin:12px 0 0;"><strong>Message:</strong> <?= nl2br(e($ev['message'])) ?></p><?php endif ?>
<p style="margin:20px 0 0;"><a href="<?= e(site_url('/admin/app/#/events')) ?>" style="display:inline-block;background:#1a1612;color:#f8f4ec;text-decoration:none;padding:12px 22px;border-radius:999px;">Open the Events calendar</a></p>
