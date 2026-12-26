<?php require_once __DIR__ . '/partials.php'; ?>
<section class="page-head">
  <h1 class="display-sm">Your <em>bag</em></h1>
</section>

<section class="sec sec--bag">
<?php if (!$lines): ?>
  <p class="empty">Your bag is empty. <a href="/shop/">Find something pretty →</a></p>
<?php else: ?>
  <div class="bag">
    <ul class="bag__lines">
      <?php foreach ($lines as $l): ?>
        <li class="line">
          <a class="line__img" href="/product/<?= e($l['slug']) ?>/"><?= img($l['image'], $l['name'], '96px') ?></a>
          <div class="line__info">
            <a class="line__name" href="/product/<?= e($l['slug']) ?>/"><?= e($l['name']) ?></a>
            <span class="line__unit"><?= money($l['price_cents']) ?> each</span>
          </div>
          <form method="post" action="/bag/" class="line__qty">
            <?= csrf_field() ?><input type="hidden" name="key" value="<?= e($l['key']) ?>"><input type="hidden" name="action" value="set">
            <label><span class="sr">Quantity for <?= e($l['name']) ?></span>
              <input type="number" name="qty" value="<?= (int) $l['qty'] ?>" min="0" max="<?= $l['digital_file'] ? 1 : min($l['stock_qty'] ?? 99, option_left($l, $l['option']) ?? 99) ?>" onchange="this.form.submit()"></label>
            <noscript><button>Update</button></noscript>
          </form>
          <span class="line__total"><?= money($l['line_cents']) ?></span>
          <form method="post" action="/bag/"><?= csrf_field() ?><input type="hidden" name="key" value="<?= e($l['key']) ?>"><input type="hidden" name="action" value="remove">
            <button class="line__remove" aria-label="Remove <?= e($l['name']) ?>">×</button></form>
        </li>
      <?php endforeach ?>
    </ul>

    <aside class="bag__sum">
      <p class="row"><span>Subtotal</span><strong><?= money($subtotal) ?></strong></p>
      <?php if ($digitalOnly): ?>
      <p class="note-delivery"><strong>Instant PDF download:</strong> no delivery fee. Your download link arrives as soon as you have paid.</p>
      <?php else: ?>
      <p class="note-delivery"><strong>Delivery is not included</strong> in the prices above. Choose your delivery option at checkout:</p>
      <ul class="muted">
        <?php foreach ($shipping as $s): ?><li><?= e($s['name']) ?>: <?= $s['price_cents'] ? money((int) $s['price_cents']) : 'free, arranged on WhatsApp' ?></li><?php endforeach ?>
      </ul>
      <?php endif ?>
      <?php $waOrder = whatsapp_link("Hi Alora! I'd like to order:\n" . implode("\n", array_map(fn ($l) => "{$l['qty']} × {$l['name']}", $lines))
        // Boxes and own pictures: the details go along (a picture itself is sent in the chat).
        . (($n = bag_notes()) ? "\n\n" . preg_replace('#, picture /admin/uploads/\d{8}-[a-f0-9]{16}\.\w+#', ' (I will send my picture here)', implode("\n", $n)) : '')) ?>
      <?php if ($payOpen): ?>
      <a class="pill pill--lg pill--block" href="/checkout/">Checkout</a>
      <a class="link" href="<?= e($waOrder) ?>" target="_blank" rel="noopener">Or order on WhatsApp →</a>
      <?php else: ?>
      <a class="pill pill--lg pill--block" href="<?= e($waOrder) ?>" target="_blank" rel="noopener"><?= wa_icon() ?> Order on WhatsApp</a>
      <p class="muted small">Online card payment opens soon. Send us your bag on WhatsApp and we will confirm your total and how to pay.</p>
      <?php endif ?>
    </aside>
  </div>
<?php endif ?>
</section>
