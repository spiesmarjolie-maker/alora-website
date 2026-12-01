<?php require_once __DIR__ . '/partials.php';
$each = (int) $scoop['price_cents'];
?>
<section class="page-head page-head--center">
  <p class="eyebrow">Surprise, surprise</p>
  <h1 class="display-sm">Mystery <em>Scoop</em></h1>
  <p class="lead">A scoop of surprise goodies, hand-picked and packed by us. Every scoop is different, and every one is a little treat. <?= money($each) ?> per scoop.</p>
</section>

<section class="sec sec--scoop">
  <form class="scoop" method="post" action="/bag/" data-scoop data-each="<?= $each ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $scoop['id'] ?>">
    <input type="hidden" name="action" value="add">

    <!-- Scoop it yourself: each tap carries a scoop of gold olives from the bowl onto the mirror tray
         (and sets the number of scoops below). Pieces made in Flow: tools/scoop-sprites.py. -->
    <div class="scoop__art sp" data-scoop-play>
      <img class="sp__tray" src="/assets/img/scoop/mirror-tray.webp" alt="" width="900" height="464">
      <div class="sp__pile" data-sp-pile aria-hidden="true"></div>
      <img class="sp__bowl" src="/assets/img/scoop/olive-bowl.webp" alt="" width="760" height="595" data-sp-bowl>
      <div class="sp__tool" data-sp-tool aria-hidden="true">
        <img class="sp__empty" src="/assets/img/scoop/gold-scoop.webp" alt="" width="520" height="146">
        <img class="sp__full" src="/assets/img/scoop/gold-scoop-full.webp" alt="" width="520" height="201">
      </div>
      <div class="sp__bar">
        <button type="button" class="pill pill--gold sp__go" data-sp-go>Scoop!</button>
        <button type="button" class="sp__undo" data-sp-undo hidden>Tip one back</button>
      </div>
      <p class="sp__count" data-sp-count aria-live="polite">Tap <strong>Scoop!</strong> to fill your tray</p>
    </div>

    <div class="scoop__pick">
      <fieldset>
        <legend class="eyebrow">How many scoops?</legend>
        <div class="scoop__options">
          <?php for ($n = 1; $n <= 7; $n++): ?>
            <label class="scoop__opt">
              <input type="radio" name="qty" value="<?= $n ?>" <?= $n === 1 ? 'checked' : '' ?>>
              <span class="scoop__n"><?= $n ?></span>
              <span class="scoop__label"><?= $n === 1 ? 'scoop' : 'scoops' ?></span>
              <span class="scoop__price"><?= money($each * $n) ?></span>
            </label>
          <?php endfor ?>
        </div>
      </fieldset>
      <p class="scoop__total"><span>Total</span><strong data-scoop-total><?= money($each) ?></strong></p>
      <button class="pill pill--lg pill--block">Add to bag</button>
      <p class="note-delivery"><strong>Delivery is not included</strong> and is added at checkout: <?= delivery_prices() ?>.</p>
      <ul class="pd__notes">
        <li>Each scoop is a surprise: no two are the same</li>
        <li>Lovingly packed by hand</li>
        <li>Questions? <a href="<?= e(whatsapp_link('Hi Alora! I have a question about the Mystery Scoops.')) ?>" target="_blank" rel="noopener"><?= wa_icon() ?>Ask us on WhatsApp</a></li>
      </ul>
    </div>
  </form>
</section>
