<?php require_once __DIR__ . '/partials.php';
$defaultSlug = isset($combos['teachers-box-combo-1']) ? 'teachers-box-combo-1' : array_key_first($combos);
$f = $form + ['combo' => $defaultSlug, 'name' => '', 'line' => '', 'colour' => 'blue', 'theme' => 'florals', 'wish' => ''];
if (!isset($combos[$f['combo']])) {
    $f['combo'] = array_key_first($combos);
}
$selectedCombo = $combos[$f['combo']];
$boxCents = (int) $selectedCombo['price_cents'];
$colours = TB_COLOURS;   // defined in app/pages/teachers-box.php
$themes = TB_THEMES;
?>
<section class="page-head page-head--center">
  <p class="eyebrow">Unique designs · your name · your grade · your subject · your style</p>
  <h1 class="display-sm">Teachers <em>Box</em></h1>
  <p class="lead">A personalised plastic stationery &amp; classroom organiser box, filled and ready for class. Pick your combo below, add your name and design (or upload your own picture), and add extra stationery or a little pampering.</p>
</section>

<form class="tb" method="post" action="/teachers-box/" enctype="multipart/form-data" data-tb data-box="<?= $boxCents ?>">
  <?= csrf_field() ?>

  <!-- Live preview of the box lid: colour, design or own picture, name and line 2. -->
  <aside class="tb__side">
    <div class="tb__box" data-tb-box data-colour="<?= e($f['colour']) ?>" data-theme="<?= e($f['theme']) ?>" aria-hidden="true">
      <div class="tb__lid">
        <div class="tb__label">
          <img class="tb__pic" data-tb-pic alt="" hidden>
          <span class="tb__art"></span>
          <span class="tb__name" data-tb-name><?= e($f['name'] ?: 'Ms Spies') ?></span>
          <span class="tb__line" data-tb-line><?= e($f['line'] ?: 'Grade 1 Teacher') ?></span>
        </div>
      </div>
    </div>
    <p class="tb__hint">A preview only: we design your box by hand and WhatsApp you if anything needs checking.</p>

    <div class="bab__sum">
      <p class="row"><span data-tb-box-label>Teachers Box · <?= e($selectedCombo['label']) ?></span><span data-tb-box-price><?= money($boxCents) ?></span></p>
      <p class="row"><span data-tb-count>No extras</span><span data-tb-extras>R0,00</span></p>
      <p class="row row--total"><span>Your set</span><strong data-tb-total><?= money($boxCents) ?></strong></p>
      <button class="pill pill--lg pill--block">Add my Teachers Box to the bag</button>
      <p class="note-delivery"><strong>Delivery is not included</strong> and is added at checkout.</p>
    </div>
  </aside>

  <div class="tb__main">
    <fieldset class="tb__step">
      <legend class="tb__h"><span>1</span> Choose your combo</legend>
      <div class="tb__combos">
        <?php foreach ($combos as $slug => $c): ?>
          <label class="tb__combo">
            <input type="radio" name="combo" value="<?= e($slug) ?>"
                   data-price="<?= (int) $c['price_cents'] ?>"
                   data-label="Teachers Box · <?= e($c['label']) ?>"
                   <?= $f['combo'] === $slug ? 'checked' : '' ?>>
            <?php if (!empty($c['image'])): ?>
              <span class="tb__combo-img"><?= img($c['image'], $c['name'], '(min-width: 900px) 18vw, 44vw', 'loading="lazy"') ?></span>
            <?php endif ?>
            <span class="tb__combo-head">
              <strong><?= e($c['label']) ?></strong>
              <span class="tb__combo-price"><?= money((int) $c['price_cents']) ?></span>
            </span>
            <?php if (!empty($c['tag'])): ?>
              <span class="tb__combo-tag"><?= e($c['tag']) ?></span>
            <?php endif ?>
            <?php if (!empty($c['items'])): ?>
              <ul class="tb__combo-list">
                <?php foreach ($c['items'] as $it): ?><li><?= e($it) ?></li><?php endforeach ?>
              </ul>
            <?php endif ?>
          </label>
        <?php endforeach ?>
      </div>
    </fieldset>

    <fieldset class="tb__step">
      <legend class="tb__h"><span>2</span> Your name on the box</legend>
      <label class="field"><span>Name (for example "Ms Spies" or "Juffrou Rulyn")</span>
        <input name="box_name" maxlength="30" required value="<?= e($f['name']) ?>" data-tb-in="name" autocomplete="off"></label>
      <label class="field"><span>Second line: grade or subject (optional)</span>
        <input name="box_line" maxlength="50" value="<?= e($f['line']) ?>" data-tb-in="line" placeholder="Grade 1 Teacher" autocomplete="off"></label>
    </fieldset>

    <fieldset class="tb__step">
      <legend class="tb__h"><span>3</span> Box colour</legend>
      <div class="tb__swatches">
        <?php foreach ($colours as $k => $label): ?>
          <label class="tb__swatch tb__swatch--<?= $k ?>"><input type="radio" name="colour" value="<?= $k ?>" <?= $f['colour'] === $k ? 'checked' : '' ?>><span><?= e($label) ?></span></label>
        <?php endforeach ?>
      </div>
    </fieldset>

    <fieldset class="tb__step">
      <legend class="tb__h"><span>4</span> Design</legend>
      <div class="tb__themes">
        <?php foreach ($themes as $k => $label): ?>
          <label class="tb__theme tb__theme--<?= $k ?>"><input type="radio" name="theme" value="<?= $k ?>" <?= $f['theme'] === $k ? 'checked' : '' ?>><span class="tb__theme-art"></span><span><?= e($label) ?></span></label>
        <?php endforeach ?>
      </div>
      <label class="field tb__upload"><span>Your own picture for the box (a logo, your class photo, a drawing). JPG, PNG or iPhone photo, up to 10 MB.</span>
        <input type="file" name="picture" accept="image/jpeg,image/png,image/webp,image/heic,image/heif,.heic" data-tb-file></label>
      <label class="field"><span>Anything else about your design? (font, favourite colours, subject icons)</span>
        <textarea name="wish" rows="2" maxlength="300"><?= e($f['wish']) ?></textarea></label>
    </fieldset>

    <?php if (!empty($lids)): ?>
    <div class="tb__step">
      <h2 class="tb__h"><span>★</span> Boxes we've made for teachers</h2>
      <div class="carousel" data-carousel>
        <div class="carousel__track tb__lids" data-carousel-track tabindex="0" aria-label="Boxes we've made, swipe for more">
          <?php foreach ($lids as $l): ?>
            <figure class="tb__lid-card">
              <?= img($l['path'], $l['caption'], '(min-width: 900px) 30vw, 75vw', 'loading="lazy"') ?>
              <figcaption><?= e($l['caption']) ?></figcaption>
            </figure>
          <?php endforeach ?>
        </div>
        <button type="button" class="carousel__btn carousel__btn--prev" data-carousel-prev aria-label="Previous box">‹</button>
        <button type="button" class="carousel__btn carousel__btn--next" data-carousel-next aria-label="Next box">›</button>
        <div class="carousel__dots" data-carousel-dots aria-hidden="true"></div>
      </div>
    </div>
    <?php endif ?>

    <?php if ($addons): ?>
    <fieldset class="tb__step">
      <legend class="tb__h"><span>5</span> Optional add-ons</legend>
      <div class="tb__addons">
        <?php foreach ($addons as $a): ?>
          <label class="tb__addon"><input type="checkbox" name="addons[]" value="<?= (int) $a['id'] ?>" data-price="<?= (int) $a['price_cents'] ?>">
            <span><?= e(preg_replace('/^Teachers Box add-on: /', '', $a['name'])) ?></span><strong><?= money((int) $a['price_cents']) ?></strong></label>
        <?php endforeach ?>
      </div>
    </fieldset>
    <?php endif ?>

    <?php $groups = [[6, 'Add stationery from the shop', 'We pack these into your box too.', $extras],
        [7, 'Add a little pampering', 'Masks, bath bombs, lip gloss and other beauty treats for a teacher who deserves a break.', $pamper]];
    foreach ($groups as [$no, $head, $sub, $items]): if (!$items) continue; ?>
    <fieldset class="tb__step">
      <legend class="tb__h"><span><?= $no ?></span> <?= $head ?></legend>
      <p class="muted"><?= $sub ?></p>
      <div class="bab__grid">
        <?php foreach ($items as $p): ?>
          <label class="bab__item">
            <input type="checkbox" name="extras[]" value="<?= (int) $p['id'] ?>" data-price="<?= (int) $p['price_cents'] ?>">
            <span class="bab__img"><?= img($p['image'], $p['name'], '(min-width: 900px) 14vw, 30vw', 'loading="lazy"') ?></span>
            <span class="bab__name"><?= e($p['name']) ?></span>
            <span class="bab__price"><?= money((int) $p['price_cents']) ?></span>
            <span class="bab__add"><span class="bab__add-in">Add to box</span><span class="bab__add-on">In your box ✓</span></span>
          </label>
        <?php endforeach ?>
      </div>
    </fieldset>
    <?php endforeach ?>
  </div>

  <div class="bab__bar">
    <span class="bab__bar-txt"><strong data-tb-total-bar><?= money($boxCents) ?></strong> Teachers Box</span>
    <button class="pill pill--gold">Add to bag</button>
  </div>
</form>
