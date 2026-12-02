<?php require_once __DIR__ . '/partials.php'; ?>
<section class="page-head page-head--center">
  <p class="eyebrow">Order <?= e($d['number']) ?></p>
  <?php if ($problem): ?>
    <h1 class="display-sm">Download <em>not available</em></h1>
    <p class="lead"><?= e($problem) ?></p>
    <p class="actions actions--center">
      <a class="pill" href="<?= e(whatsapp_link("Hi Alora! I need help with my download for order {$d['number']}.")) ?>" target="_blank" rel="noopener"><?= wa_icon() ?>WhatsApp us</a>
    </p>
  <?php else: ?>
    <h1 class="display-sm">Your <em>download</em></h1>
    <p class="lead"><?= e($d['name']) ?> (PDF)</p>
    <form class="download" method="post" action="/download/<?= e($d['token']) ?>/" data-download>
      <button class="pill pill--lg">Download your PDF</button>
    </form>
    <p class="muted small download__note">This link works <strong>once</strong>. Save the file somewhere safe once it has downloaded, for example your Files or Books app on a phone.</p>
  <?php endif ?>
  <p><a class="link" href="<?= e($orderLink) ?>">Back to your order →</a></p>
</section>
<script>
  // After the click the link is used up: say so instead of offering the button again.
  document.querySelector('[data-download]')?.addEventListener('submit', (e) => {
    const f = e.currentTarget;
    setTimeout(() => { f.innerHTML = '<p class="digital-note"><strong>Your download has started.</strong> Look in your Downloads folder.</p>'; }, 300);
  });
</script>
