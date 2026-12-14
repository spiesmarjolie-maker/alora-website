<h1>PDF orders</h1>
<p class="muted">Everything that is downloaded instead of posted. You never have to send these yourself: the shop does it as soon as the payment goes through.</p>

<?php if (!$rows): ?>
  <p class="panel">No PDF orders yet. The first one shows up here as soon as a customer has paid.</p>
<?php else: ?>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>Order</th><th>PDF</th><th>Customer</th><th>Paid</th><th>Download</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r):
    [$cls, $state] = match (true) {
        $r['order_status'] === 'cancelled' => ['cancelled', 'Order cancelled'],
        (bool) $r['usable'] => ['paid', $r['last_used'] ? 'New link sent, waiting' : 'Link sent, not opened yet'],
        $r['used_at'] !== null => ['completed', 'Downloaded ' . date('j M, H:i', strtotime($r['used_at'] . ' UTC'))],
        default => ['cancelled', 'Link ran out, not downloaded'],
    }; ?>
    <tr>
      <td><a href="/admin/orders/<?= (int) $r['order_id'] ?>/"><strong><?= e($r['number']) ?></strong></a></td>
      <td><?= e($r['name']) ?></td>
      <td><?= e($r['customer']) ?><br><small class="muted"><?= e($r['email']) ?></small></td>
      <td><?= $r['paid_at'] ? e(date('j M, H:i', strtotime($r['paid_at'] . ' UTC'))) : '' ?></td>
      <td><span class="pill-s pill-s--<?= $cls ?>"><?= e($state) ?></span></td>
      <td class="r"><?php if ($r['order_status'] !== 'cancelled'): ?><form method="post" action="/admin/pdf-orders/"><?= csrf_field() ?><input type="hidden" name="download" value="<?= (int) $r['id'] ?>"><button class="btn btn--ghost">Email a new link</button></form><?php endif ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table></div>
<?php endif ?>

<div class="cols mt">
  <section class="panel">
    <h2>Your PDFs</h2>
    <table class="tbl">
      <?php foreach ($products as $p): $ok = is_file(DIGITAL_DIR . '/' . basename($p['digital_file'])); ?>
        <tr><td><a href="/admin/products/<?= (int) $p['id'] ?>/"><?= e($p['name']) ?></a><br><small class="muted"><?= money((int) $p['price_cents']) ?> · <?= (int) $p['sold'] ?> sold<?= $p['active'] ? '' : ' · hidden' ?></small></td>
          <td class="r"><?= $ok ? '<a class="btn btn--ghost" href="/admin/pdf-orders/file/' . (int) $p['id'] . '/">Open the PDF</a>' : '<span class="pill-s pill-s--cancelled">File missing</span>' ?></td></tr>
      <?php endforeach ?>
    </table>
    <p class="muted small">New PDF? Go to Products, New product, and add the file under "Digital download".</p>
  </section>

  <section class="panel">
    <h2>How a PDF order works</h2>
    <ol class="steps">
      <li><strong>The customer puts the PDF in their bag</strong> and checks out. They only fill in a name, email and cell number. No account and no delivery address are needed, and there is no delivery fee.</li>
      <li><strong>They pay with Payfast.</strong></li>
      <li><strong>The shop sends the PDF by itself.</strong> A download button shows on their order page straight away, and the same button goes to their email.</li>
      <li><strong>The button works once</strong> and lasts <?= DOWNLOAD_DAYS ?> days, so it can't be passed around.</li>
      <li><strong>Lost it, or a wrong click?</strong> Press "Email a new link" next to their order. The old link stops working.</li>
    </ol>
    <h3>Is everything ready?</h3>
    <ul class="steps">
      <li><?= $payLive ? '✅ Payfast is live.' : '⏳ Payfast is not live yet, so nobody can buy a PDF online. Fill in your keys under Settings.' ?></li>
      <li><?= $mailFrom && str_ends_with($mailFrom, '@' . preg_replace('#^https?://(www\.)?#', '', (string) setting('site_url', ''))) ? '✅ Emails go out from ' . e($mailFrom) . '.'
        : '⏳ Emails should go out from an address on your own web address (like orders@helloalora.co.za), otherwise they can land in spam. Fill it in under Settings, "Send emails from".' ?></li>
      <li>Until Payfast is live, people order on WhatsApp. Once their EFT shows in your bank, press "Open the PDF" here and send them the file on WhatsApp.</li>
    </ul>
  </section>
</div>
