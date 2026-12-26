<?php
require_once __DIR__ . '/partials.php';
$left = $p['stock_qty'] === null ? null : (int) $p['stock_qty'];
$sale = $p['regular_cents'] > $p['price_cents'];
$buyable = $p['price_cents'] > 0 && $left !== 0;
$digital = !empty($p['digital_file']);                // a PDF download: nothing is posted
$schema = [
    '@context' => 'https://schema.org', '@type' => 'Product', 'name' => $p['name'],
    'image' => array_map(fn ($i) => "/media/{$i['path']}-1200.webp", $images),
    'offers' => ['@type' => 'Offer', 'priceCurrency' => 'ZAR', 'price' => number_format($p['price_cents'] / 100, 2, '.', ''),
        'availability' => $left === 0 ? 'https://schema.org/OutOfStock' : 'https://schema.org/InStock'],
];
if ($p['price_cents'] <= 0) {
    unset($schema['offers']); // not priced yet (Unsorted)
}
?>
<script type="application/ld+json"><?= json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>

<section class="pd">
  <p class="crumbs"><a href="/">Home</a> / <?php if ($cats): ?><a href="/product-category/<?= e($cats[0]['slug']) ?>/"><?= e($cats[0]['name']) ?></a> / <?php endif ?><?= e($p['name']) ?></p>
  <div class="pd__grid">
    <?php // Which photo shows which choice: by its text, or for designs (lids, patterns) one photo each in the same order.
      $opts = product_options($p);
      $colours = !array_filter($opts, fn ($o) => colour_hex($o) === '#e8dcc5');
      $optPhoto = [];
      foreach ($opts as $i => $o) {
          foreach ($images as $im) if ($im['alt'] === "{$p['name']} – $o") $optPhoto[$o] = $im['path'];
          if (!$colours && count($opts) === count($images)) $optPhoto[$o] ??= $images[$i]['path'];
      } ?>
    <div class="pd__gallery" data-gallery>
      <div class="pd__main" data-reveal><?= $images ? img($images[0]['path'], $images[0]['alt'], '(min-width: 900px) 50vw, 100vw', 'data-main fetchpriority="high"') : img(null, '') ?>
        <?php if (count($images) > 1): ?><button type="button" class="pd__step pd__step--prev" data-step="-1" aria-label="Previous photo">‹</button><button type="button" class="pd__step pd__step--next" data-step="1" aria-label="Next photo">›</button><?php endif ?></div>
      <?php if (count($images) > 1): ?>
        <div class="pd__thumbs">
          <?php foreach ($images as $i => $im): ?>
            <button type="button" data-thumb="<?= e($im['path']) ?>"<?php if (($o = array_search($im['path'], $optPhoto, true)) !== false): ?> data-opt="<?= e((string) $o) ?>"<?php endif ?> aria-label="Show photo <?= $i + 1 ?>" <?= $i ? '' : 'aria-current="true"' ?>><?= img($im['path'], '', '80px', 'loading="lazy"') ?></button>
          <?php endforeach ?>
        </div>
      <?php endif ?>
    </div>

    <div class="pd__info">
      <?php if ($cats): ?><p class="eyebrow"><?= e(implode(' · ', array_column($cats, 'name'))) ?></p><?php endif ?>
      <h1 class="display-sm"><?= e($p['name']) ?></h1>
      <p class="pd__price"><?php if ($p['price_cents'] > 0): ?><?= $sale ? '<del>' . money($p['regular_cents']) . '</del> ' : '' ?><?= money($p['price_cents']) ?><?php else: ?>Price coming soon<?php endif ?></p>
      <p class="pd__stock <?= $left === 0 ? 'is-out' : '' ?>"><?= $digital ? 'Instant PDF download' : '' ?><?= $digital ? '' : ($left === 0 ? 'Sold out' : ($left === 1 ? 'Last one!' : ($left ? "$left in stock" : 'In stock'))) ?></p>

      <?php if ($p['short_desc']): ?><div class="prose"><?= $p['short_desc'] ?></div><?php endif ?>

      <?php if ($buyable): ?>
        <?php $ownPic = in_array($p['slug'], PICTURE_PRODUCTS, true) ?>
        <form class="pd__buy" method="post" action="/bag/" data-add-form<?= $ownPic ? ' enctype="multipart/form-data"' : '' ?>>
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
          <?php if ($opts): ?>
            <fieldset class="pd__opts"><legend>Choose your <?= $colours ? 'colour' : 'design' ?></legend>
              <?php foreach ($opts as $o): ?>
                <?php $n = option_left($p, $o) ?>
                <label class="opt<?= ($n === 0 ? ' is-out' : '') . ($colours ? '' : (isset($optPhoto[$o]) ? ' opt--photo' : ' opt--text')) ?>"><input type="radio" name="option" value="<?= e($o) ?>" required<?= $n === 0 ? ' disabled' : '' ?>><?php if ($colours): ?><span class="opt__dot" style="--c: <?= e(colour_hex($o)) ?>"></span><?php elseif (isset($optPhoto[$o])): ?><?= img($optPhoto[$o], '', '90px') ?><?php endif ?><?= e($o) ?><?php if ($n !== null): ?> <small><?= $n ? "$n left" : 'sold out' ?></small><?php endif ?></label>
              <?php endforeach ?>
            </fieldset>
          <?php endif ?>
          <?php if ($ownPic): ?>
            <label class="field pd__pic"><span><strong>Want your own picture on the cookies?</strong> (optional)<br>Please use a <strong>black and white picture</strong>: we print it onto the cookies, ready to paint. Simple line drawings work best. JPG, PNG or iPhone photo, up to 10 MB.</span>
              <input type="file" name="picture" accept="image/jpeg,image/png,image/webp,image/heic,image/heif,.heic"></label>
          <?php endif ?>
          <?php if ($digital): ?>
            <input type="hidden" name="qty" value="1">
          <?php else: ?>
          <label class="qty"><span class="sr">Quantity</span>
            <input type="number" name="qty" value="1" min="1" max="<?= $left ?? 99 ?>" inputmode="numeric">
          </label>
          <?php endif ?>
          <button class="pill pill--lg">Add to bag</button>
        </form>
      <?php endif ?>
      <a class="link" href="<?= e(whatsapp_link("Hi Alora! I'm interested in: {$p['name']}")) ?>" target="_blank" rel="noopener"><?= wa_icon() ?>Ask about this on WhatsApp →</a>

      <?php if ($digital): ?>
      <ul class="pd__notes">
        <li><strong>Instant PDF download, no delivery fee.</strong> Pay securely with Payfast and your download link appears straight away on your order page and in your email.</li>
        <li>A4 pages: print at home or at a print shop as often as you like for your own use, or fill it in on a tablet.</li>
        <li>Each download link works once and lasts <?= DOWNLOAD_DAYS ?> days, so save the file when it arrives.</li>
      </ul>
      <?php else: ?>
      <ul class="pd__notes">
        <li>Lovingly packed by hand</li>
        <li><strong>Delivery is not included in the price.</strong> It is added at checkout: <?= delivery_prices() ?>.</li>
        <li>Want it personalised? <a href="<?= e(whatsapp_link("Hi Alora! Can {$p['name']} be personalised?")) ?>"><?= wa_icon() ?>Just ask</a></li>
      </ul>
      <?php endif ?>

      <?php if ($p['description']): ?><details class="pd__more" open><summary>Details</summary><div class="prose"><?= $p['description'] ?></div></details><?php endif ?>
    </div>
  </div>
</section>

<?php if ($related): ?>
<section class="sec">
  <header class="sec__head" data-reveal><p class="eyebrow">More like this</p><h2 class="display-sm">You might <em>also love</em></h2></header>
  <div class="grid"><?php foreach ($related as $r) echo card($r) ?></div>
</section>
<?php endif ?>
