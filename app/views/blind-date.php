<?php require_once __DIR__ . '/partials.php';
$price = (int) $book['price_cents'];
$out = !in_stock($book);
?>
<section class="page-head page-head--center">
  <p class="eyebrow">Mystery books</p>
  <h1 class="display-sm">Blind Date <em>with a book</em></h1>
  <p class="lead">Choose the kind of story you love, English or Afrikaans, and your favourite colour. We pick a pre-loved book, wrap it by hand and tuck in a few little treats. You only find out which book it is when you open it.</p>
</section>

<section class="sec sec--scoop">
  <form class="scoop bd" method="post" action="/bag/" data-blind>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $book['id'] ?>">
    <input type="hidden" name="action" value="add">

    <div class="scoop__art bd__art"><?php require __DIR__ . '/blind-date-art.php' ?></div>

    <div class="scoop__pick">
      <fieldset class="bd__set">
        <legend class="eyebrow">1. Your genre</legend>
        <div class="bd__genres">
          <?php foreach (BOOK_GENRES as $i => $g): ?>
            <label class="bd__genre"><input type="radio" name="genre" value="<?= e($g) ?>" <?= $i ? '' : 'checked' ?>><span><?= e($g) ?></span></label>
          <?php endforeach ?>
        </div>
      </fieldset>
      <fieldset class="bd__set">
        <legend class="eyebrow">2. Your language</legend>
        <div class="bd__genres">
          <?php foreach (BOOK_LANGUAGES as $i => $l): ?>
            <label class="bd__genre"><input type="radio" name="language" value="<?= e($l) ?>" <?= $i ? '' : 'checked' ?>><span><?= e($l) ?></span></label>
          <?php endforeach ?>
        </div>
      </fieldset>
      <fieldset class="bd__set">
        <legend class="eyebrow">3. Your favourite colour</legend>
        <div class="bd__colours">
          <?php foreach (BOOK_COLOURS as $c => $hex): ?>
            <label class="bd__colour"><input type="radio" name="colour" value="<?= e($c) ?>" <?= $c === 'Green' ? 'checked' : '' ?>><i style="background: <?= $hex ?>"></i><span><?= e($c) ?></span></label>
          <?php endforeach ?>
        </div>
      </fieldset>
      <?php if ($price && !$out): ?>
        <p class="scoop__total"><span>One wrapped book</span><strong><?= money($price) ?></strong></p>
        <button class="pill pill--lg pill--block">Add to bag</button>
        <p class="note-delivery"><strong>Delivery is not included</strong> and is added at checkout: <?= delivery_prices() ?>.</p>
      <?php else: ?>
        <p class="scoop__total"><span><?= $out ? 'Sold out for now' : 'Coming soon' ?></span></p>
        <a class="pill pill--lg pill--block" href="<?= e(whatsapp_link('Hi Alora! I would love a Blind Date with a Book.')) ?>" target="_blank" rel="noopener"><?= wa_icon() ?>Tell me when it is here</a>
      <?php endif ?>
      <ul class="pd__notes">
        <li><strong>The books in the packages are pre-loved (second-hand)</strong></li>
        <li>The title stays a secret until you unwrap it</li>
        <li>The paper, ribbon and treats may look a little different from the picture</li>
        <li>Already read something you loved? <a href="<?= e(whatsapp_link('Hi Alora! I am ordering a Blind Date with a Book. Books I have already read: ')) ?>" target="_blank" rel="noopener"><?= wa_icon() ?>Tell us on WhatsApp</a></li>
      </ul>
    </div>
  </form>
</section>
