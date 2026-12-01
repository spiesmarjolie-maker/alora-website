<?php require_once __DIR__ . '/partials.php';
/** @var array $p products by slug */
$price = fn ($slug) => money((int) $p[$slug]['price_cents']);
$cents = fn ($slug) => (int) $p[$slug]['price_cents'];
$piece = fn ($file, $alt) => '<img src="/media/diy/' . e($file) . '.webp" alt="' . e($alt) . '" loading="lazy">';
$paintCents = $cents('diy-paint-colour');
$paints = function () use ($paintCents) {
    $h = '<fieldset class="diy__paints"><legend>Paint colours <span class="muted">(' . money($paintCents) . ' a colour)</span></legend><div class="tb__swatches">';
    foreach (DIY_PAINTS as $k => $label) {
        $h .= '<label class="tb__swatch tb__swatch--' . $k . '"><input type="checkbox" name="paints[]" value="' . $k . '" data-price="' . $paintCents . '" data-label="' . e($label) . '"><span>' . e($label) . '</span></label>';
    }
    return $h . '</div></fieldset>';
};
$total = fn ($c) => '<p class="diy__total">Total <strong data-diy-total>' . money($c) . '</strong></p>';
?>
<section class="page-head page-head--center">
  <p class="eyebrow">Creative Corner · paint your own</p>
  <h1 class="display-sm">DIY <em>paint your own</em></h1>
  <p class="lead">Plaster flowers, succulents, teddies, letters and little houses, ready for you to paint. Choose your pieces and colours below.</p>
  <nav class="diy__jump" aria-label="DIY kits">
    <a href="#flower">Flower</a><a href="#succulent">Succulents</a><a href="#teddy">Teddy</a><a href="#letters">Letters</a><a href="#tall">Tall houses</a><a href="#little">Little houses</a>
  </nav>
</section>

<div class="diy">

  <form class="diy__kit" id="flower" method="post" action="/diy/" data-diy data-base="<?= $cents('diy-flower-kit') ?>" data-per="qty">
    <?= csrf_field() ?><input type="hidden" name="kit" value="flower">
    <div class="diy__img diy__img--pop"><?= img($p['diy-flower-kit']['image'], 'Plaster flower with six paint pots and a brush', '(min-width: 900px) 40vw, 100vw', 'loading="lazy"') ?>
      <!-- The flower they choose pops up big over the kit photo. -->
      <figure class="diy__pop" data-diy-pop hidden><img alt=""><img class="diy__pop-kit" src="/media/diy/kit-paints.webp" alt="Six paint pots and a brush"><figcaption></figcaption></figure></div>
    <div class="diy__body">
      <h2 class="diy__h">Paint-a-Flower kit <span><?= $price('diy-flower-kit') ?></span></h2>
      <p>A plaster flower with six pots of paint and a brush. Choose your flower:</p>
      <div class="diy__pieces diy__pieces--big">
        <?php $first = true; foreach (DIY_FLOWERS as $k => [$label, $file]): ?>
          <label class="diy__piece"><input type="radio" name="flower" value="<?= $k ?>" <?= $first ? 'checked' : '' ?>><?= $piece($file, $label) ?><span><?= e($label) ?></span></label>
        <?php $first = false; endforeach ?>
      </div>
      <label class="diy__qty">How many <input type="number" name="qty" value="1" min="1" max="20" data-diy-qty></label>
      <?= $total($cents('diy-flower-kit')) ?>
      <button class="pill">Add to bag</button>
    </div>
  </form>

  <form class="diy__kit" id="succulent" method="post" action="/diy/" data-diy data-base="<?= $cents('diy-succulent-kit') ?>" data-per="qty">
    <?= csrf_field() ?><input type="hidden" name="kit" value="succulent">
    <div class="diy__img"><?= img($p['diy-succulent-kit']['image'], 'Five plaster succulents with paints and a brush', '(min-width: 900px) 40vw, 100vw', 'loading="lazy"') ?></div>
    <div class="diy__body">
      <h2 class="diy__h">Paint-a-Succulent combo <span><?= $price('diy-succulent-kit') ?></span></h2>
      <p>Five little plaster succulents with six pots of paint and a brush.</p>
      <label class="diy__qty">How many <input type="number" name="qty" value="1" min="1" max="20" data-diy-qty></label>
      <?= $total($cents('diy-succulent-kit')) ?>
      <button class="pill">Add to bag</button>
    </div>
  </form>

  <form class="diy__kit" id="teddy" method="post" action="/diy/" data-diy data-base="<?= $cents('diy-teddy-kit') ?>" data-per="qty">
    <?= csrf_field() ?><input type="hidden" name="kit" value="teddy">
    <div class="diy__img"><?= img($p['diy-teddy-kit']['image'], 'Plaster teddy with a heart, with paints', '(min-width: 900px) 40vw, 100vw', 'loading="lazy"') ?></div>
    <div class="diy__body">
      <h2 class="diy__h">Paint-a-Teddy combo <span><?= $price('diy-teddy-kit') ?></span></h2>
      <p>A plaster teddy holding a heart, with six pots of paint and a brush.</p>
      <label class="diy__qty">How many <input type="number" name="qty" value="1" min="1" max="20" data-diy-qty></label>
      <?= $total($cents('diy-teddy-kit')) ?>
      <button class="pill">Add to bag</button>
    </div>
  </form>

  <form class="diy__kit" id="letters" method="post" action="/diy/" data-diy data-letter="<?= $cents('diy-letter') ?>">
    <?= csrf_field() ?><input type="hidden" name="kit" value="letters">
    <div class="diy__img diy__img--letters">
      <?= img($p['diy-letter']['image'], 'Plaster letters spelling ALORA, with paints', '(min-width: 900px) 40vw, 100vw', 'loading="lazy" data-diy-photo') ?>
      <!-- Live preview: the typed name in plaster letters (tiles from tools/diy-letters.py). -->
      <div class="diy__word" data-diy-preview hidden aria-live="polite"></div>
      <img class="diy__brush" src="/media/diy/kit-brush.webp" alt="" data-diy-brush hidden>
      <div class="diy__picked" data-diy-picked hidden aria-live="polite"></div>
    </div>
    <div class="diy__body">
      <h2 class="diy__h">Letters <span><?= $price('diy-letter') ?> a letter</span></h2>
      <p>Spell a name or word in plaster letters to paint. Comes with a brush.</p>
      <label class="field"><span>Your letters (A to Z)</span>
        <input name="word" maxlength="40" placeholder="ALORA" autocomplete="off" data-diy-word required></label>
      <p class="muted diy__count" data-diy-count>0 letters</p>
      <?= $paints() ?>
      <?= $total(0) ?>
      <button class="pill">Add to bag</button>
    </div>
  </form>

  <form class="diy__kit" id="tall" method="post" action="/diy/" data-diy>
    <?= csrf_field() ?><input type="hidden" name="kit" value="tall">
    <div class="diy__img diy__img--scene"><?= img($p['diy-tall-house']['image'], 'Three tall plaster houses with paints', '(min-width: 900px) 40vw, 100vw', 'loading="lazy" data-diy-photo') ?>
      <!-- The houses they choose pop up here, with the brush and their paint colours (site.js). -->
      <div class="diy__scene" data-diy-scene hidden aria-live="polite"><div class="diy__scene-row" data-diy-row></div>
        <img class="diy__brush" src="/media/diy/kit-brush.webp" alt="A brush"><div class="diy__picked" data-diy-picked hidden></div></div></div>
    <div class="diy__body">
      <h2 class="diy__h">Tall houses <span><?= $price('diy-tall-house') ?> a house</span></h2>
      <p>Choose how many of each house you would like. Comes with a brush.</p>
      <div class="diy__pieces diy__pieces--big">
        <?php foreach (DIY_TALL as $k => [$label, $file]): ?>
          <label class="diy__piece"><?= $piece($file, $label) ?><span><?= e($label) ?></span>
            <input type="number" name="house[<?= $k ?>]" value="0" min="0" max="20" data-price="<?= $cents('diy-tall-house') ?>" aria-label="How many: <?= e($label) ?>"></label>
        <?php endforeach ?>
      </div>
      <?= $paints() ?>
      <?= $total(0) ?>
      <button class="pill">Add to bag</button>
    </div>
  </form>

  <form class="diy__kit diy__kit--wide" id="little" method="post" action="/diy/" data-diy>
    <?= csrf_field() ?><input type="hidden" name="kit" value="little">
    <div class="diy__body">
      <h2 class="diy__h">Little houses &amp; churches <span><?= $price('diy-little-house') ?> a house</span></h2>
      <p>Choose how many of each design you would like. Comes with a brush.</p>
      <div class="diy__scene diy__scene--stick" data-diy-scene hidden aria-live="polite"><div class="diy__scene-row" data-diy-row></div>
        <img class="diy__brush" src="/media/diy/kit-brush.webp" alt="A brush"><div class="diy__picked" data-diy-picked hidden></div></div>
      <?php foreach (DIY_LITTLE as $group => $items): ?>
        <h3 class="diy__group"><?= e($group) ?></h3>
        <div class="diy__pieces">
          <?php $n = 0; foreach ($items as $k => $file): $label = DIY_LITTLE_ONE[$group] . ' ' . ++$n; ?>
            <label class="diy__piece"><?= $piece($file, $label) ?><span><?= $n ?></span>
              <input type="number" name="house[<?= $k ?>]" value="0" min="0" max="20" data-price="<?= $cents('diy-little-house') ?>" aria-label="How many: <?= e($label) ?>"></label>
          <?php endforeach ?>
        </div>
      <?php endforeach ?>
      <?= $paints() ?>
      <?= $total(0) ?>
      <button class="pill">Add to bag</button>
    </div>
  </form>

  <p class="note-delivery"><strong>Delivery is not included</strong> and is added at checkout.</p>
</div>
