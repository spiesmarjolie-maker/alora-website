<?php require_once __DIR__ . '/partials.php'; ?>
<!-- About: the owner's own words (approved 2026-11-25). -->
<section class="page-head"><p class="eyebrow">About Alora</p><h1 class="display-sm">For women, <em>by women.</em></h1>
  <p class="lead">Where dreams meet light.</p></section>
<section class="sec">
  <article class="story">
    <div class="story__part" data-reveal>
      <p class="story__intro">Alora was born from a love for <strong>beautiful things</strong>, creativity and <strong>the little details</strong> that make life special.</p>
      <p>Established in 2025, what began as a small South African business grew into something much bigger than we first imagined. It became a dream of bringing together beauty, creativity, thoughtful gifting and everyday luxuries <strong>in one place</strong>.</p>
      <p>Today, that dream shines as <strong>Alora — where dreams meet light.</strong></p>
      <p>Our vision has grown, and <strong>the heart behind everything</strong> remains the same.</p>
    </div>

    <?php // The owner's own photos and words, filled in under Admin, About page.
    $me = trim((string) setting('about_me', ''));
    $photos = json_decode((string) setting('about_photos', '[]'), true) ?: [];
    if ($me !== '' || $photos): ?>
    <div class="story__part owner" data-reveal>
      <h2 class="display-sm">Meet the heart <em>behind Alora.</em></h2>
      <?php if ($photos): ?><div class="owner__photos owner__photos--<?= count($photos) ?>">
        <?php foreach ($photos as $p) echo img($p, 'The owner of Alora', '(min-width: 900px) 24vw, 46vw', 'loading="lazy"') ?>
      </div><?php endif ?>
      <?php foreach (preg_split('/\R\s*\R/', $me, -1, PREG_SPLIT_NO_EMPTY) as $para): ?><p><?= nl2br(e(trim($para))) ?></p><?php endforeach ?>
    </div>
    <?php endif ?>

    <div class="story__part" data-reveal>
      <h2 class="display-sm">A little something <em>for everyone.</em></h2>
      <p>We believe that beauty can be found in the simplest things. A little self-care after a long day, a beautiful journal waiting to be filled, a personalised gift <strong>chosen with love</strong>, or something special that <strong>simply makes you smile</strong>.</p>
      <p>At Alora, we bring together a thoughtfully curated collection of beauty and pampering essentials, jewellery, stationery, creative treasures, home accessories, faith-inspired gifts, personalised products and beautifully assembled gift sets.</p>
      <p class="chips"><a href="/product-category/bath-body/">Beauty &amp; pamper</a><a href="/product-category/accessories/">Jewellery</a><a href="/product-category/nails/">Press-ons</a><a href="/product-category/stationary-lovers/">Stationery</a><a href="/product-category/home-glow/">Home</a><a href="/product-category/christian-girlies/">Faith gifts</a><a href="/product-category/ready-packed-gifts/">Gift sets</a></p>
      <p>Whether you're looking to <strong>spoil yourself</strong>, surprise someone special, celebrate a milestone or add a little luxury to your everyday routine, we want you to find something that <strong>feels just right</strong>.</p>
    </div>

    <div class="story__part" data-reveal>
      <h2 class="display-sm">Thoughtfully chosen. <em>Lovingly created.</em></h2>
      <p>We have a passion for creativity, meaningful details and making <strong>ordinary things extraordinary</strong>.</p>
      <p>Some of our products are carefully selected, while others are lovingly personalised or put together with a little extra thought. From custom keepsakes and thoughtful teacher gifts to beautiful gift boxes and creative kits, we believe that the best gifts are the ones that make someone <strong>feel remembered</strong>.</p>
    </div>

    <div class="story__part" data-reveal>
      <h2 class="display-sm">More than a shop. <em>A dream in bloom.</em></h2>
      <p>Alora represents growth, new beginnings and the courage to turn <strong>little dreams into something beautiful</strong>.</p>
      <p>We are proud to be a <strong>South African small business</strong>, built on passion, creativity and the desire to bring a little more beauty into everyday life.</p>
      <p>Thank you for being part of our journey, supporting our dream and allowing us to be part of <strong>your special moments</strong>.</p>
    </div>

    <div class="story__end" data-reveal>
      <?= olive_sprig('story__sprig') ?>
      <p class="display-sm">Welcome to <em>Alora.</em></p>
      <p class="lead">Where dreams meet light, and every little detail tells a story.</p>
      <p class="actions actions--center"><a class="pill pill--gold" href="/shop/">Start shopping</a><a class="link" href="/contact/">Say hello →</a></p>
    </div>
  </article>
</section>
