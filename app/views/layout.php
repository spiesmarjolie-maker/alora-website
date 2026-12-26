<?php
/** @var string $content @var string $title */
$shop = setting('shop_name', 'Alora');
$desc = $description ?? 'Alora: where dreams meet light.';
$count = bag_count();
$msg = flash();
?><!doctype html>
<html lang="en-ZA">
<head>
<meta charset="utf-8">
<script>document.documentElement.classList.add('js')</script>
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($title === $shop ? $shop : "$title · $shop") ?></title>
<meta name="description" content="<?= e($desc) ?>">
<meta name="theme-color" content="#0e0c0a">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<?php if (!empty($ogImage)): ?><meta property="og:image" content="<?= e($ogImage) ?>"><?php endif ?>
<link rel="preload" href="/assets/fonts/cormorant-500.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="/assets/fonts/jost-400.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('css/site.css') ?>">
<link rel="icon" href="/assets/img/icon.png">
</head>
<body class="<?= !empty($dark) ? 'is-dark-top' : '' ?>">
<a class="skip" href="#main">Skip to content</a>
<?php if (is_dev()): ?><div class="preview-strip">Website preview by NFC Software Solutions</div><?php endif ?>

<header class="nav" data-nav>
  <a class="nav__brand" href="/" aria-label="<?= e($shop) ?> home">ALORA</a>
  <nav class="nav__links" aria-label="Main">
    <a href="/shop/">Shop</a>
    <a href="/product-category/ready-packed-gifts/">Gifts</a>
    <a href="/build-a-box/">Build a Box</a>
    <a href="/mystery-scoop/">Mystery Scoop</a>
    <?= book_on_sale() ? '<a href="/blind-date-with-a-book/">Mystery Books</a>' : '' ?>

    <a href="/teachers-box/">Teachers Box</a>
    <a href="/diy/">DIY</a>
    <a href="/events/">Events</a>
    <a class="nav__wide" href="/personalised/">Personalised</a>
    <a class="nav__wide" href="/about/">About</a>
    <a class="nav__wide" href="/contact/">Contact</a>
  </nav>
  <button class="nav__bag nav__find" type="button" aria-label="Search the shop" aria-expanded="false" aria-controls="find" data-find-btn>
    <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M15.5 15.5 21 21" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
  </button>
  <a class="nav__bag nav__acct" href="/account/" aria-label="<?= customer() ? 'My account' : 'Sign in' ?>">
    <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><circle cx="12" cy="8" r="4" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M4 21c1.6-4 4.6-6 8-6s6.4 2 8 6" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>
  </a>
  <a class="nav__bag" href="/bag/" aria-label="Your bag, <?= $count ?> items">
    <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M5 8h14l-1 12H6z M9 8a3 3 0 0 1 6 0" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>
    <span class="nav__count" data-bag-count <?= $count ? '' : 'hidden' ?>><?= $count ?></span>
  </a>
  <a class="pill nav__shop" href="/shop/">Shop</a>
  <button class="nav__bag nav__burger" type="button" aria-label="Menu" aria-expanded="false" aria-controls="menu" data-menu-btn>
    <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M4 8h16M4 16h16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
  </button>
</header>
<div class="find" id="find" data-find hidden data-lenis-prevent data-wa="<?= e(whatsapp_link('')) ?>">
  <form class="find__form" action="/shop/" method="get" role="search">
    <label class="sr" for="find-q">Search the shop</label>
    <input id="find-q" type="search" name="q" placeholder="What are you looking for?" autocomplete="off" enterkeyhint="search" data-find-input>
    <button class="pill" type="submit">Search</button>
  </form>
  <div class="find__body" data-find-body>
    <p class="find__h">Popular</p>
    <p class="find__chips">
      <?php foreach (['Earrings', 'Tumblers', 'Bookmarks', 'Press-on nails', 'Spa sets', 'Lip gloss', 'Perfume', 'Bible journaling'] as $w): ?>
        <a href="/shop/?q=<?= e(rawurlencode($w)) ?>"><?= e($w) ?></a>
      <?php endforeach ?>
    </p>
    <p class="find__h">Gifts made for you</p>
    <p class="find__chips">
      <a href="/teachers-box/">Teachers Box</a><a href="/build-a-box/">Build a Box</a><a href="/mystery-scoop/">Mystery Scoop</a><?= book_on_sale() ? '<a href="/blind-date-with-a-book/">Mystery Books</a>' : '' ?><a href="/diy/">DIY paint your own</a><a href="/personalised/">Personalised</a><a href="/events/">Book an event</a>
    </p>
  </div>
  <div class="find__results" data-find-results aria-live="polite"></div>
</div>
<div class="menu" id="menu" data-menu hidden>
  <nav aria-label="Menu">
    <a href="/shop/">Shop</a>
    <a href="/product-category/ready-packed-gifts/">Gifts</a>
    <a href="/build-a-box/">Build a Box</a>
    <a href="/mystery-scoop/">Mystery Scoop</a>
    <?= book_on_sale() ? '<a href="/blind-date-with-a-book/">Mystery Books</a>' : '' ?>

    <a href="/teachers-box/">Teachers Box</a>
    <a href="/diy/">DIY</a>
    <a href="/events/">Events</a>
    <a href="/personalised/">Personalised</a>
    <a href="/about/">About</a>
    <a href="/contact/">Contact</a>
  </nav>
  <nav class="menu__cats" aria-label="Shop by category">
    <p class="menu__h">Shop by category</p>
    <?php foreach (array_filter(categories(), fn ($c) => $c['n'] > 0) as $c): ?>
      <a href="/product-category/<?= e($c['slug']) ?>/"><?= e($c['name']) ?> <small><?= (int) $c['n'] ?></small></a>
    <?php endforeach ?>
  </nav>
</div>

<?php if ($msg): ?><div class="toast is-on" role="status" data-toast><?= e($msg) ?></div><?php else: ?><div class="toast" role="status" data-toast></div><?php endif ?>

<main id="main"><?= $content ?></main>

<footer class="foot">
  <div class="foot__grid">
    <div>
      <p class="foot__brand">ALORA</p>
      <p class="foot__line">Where dreams meet light.<br>Chosen with love in South Africa.</p>
      <p class="foot__actions">
        <a class="pill pill--gold pill--wa" href="<?= e(whatsapp_link('Hi Alora! I have a question.')) ?>" target="_blank" rel="noopener"><?= wa_icon() ?>WhatsApp us</a>
        <?php if (setting('email')): ?><a class="pill pill--line" href="mailto:<?= e(setting('email')) ?>"><?= mail_icon() ?>Email us</a><?php endif ?>
      </p>
      <?= socials('socials--foot') ?>
    </div>
    <div>
      <p class="eyebrow">Shop</p>
      <ul>
        <?php foreach (array_filter(categories(), fn ($c) => $c['n'] > 0 && $c['slug'] !== 'unsorted') as $c): ?>
          <li><a href="/product-category/<?= e($c['slug']) ?>/"><?= e($c['name']) ?></a></li>
          <?php if ($c['slug'] === 'creative-corner'): ?><li class="foot__sub"><a href="/diy/">DIY paint your own</a></li><?php endif ?>
          <?php if ($c['slug'] === 'stationary-lovers'): ?>
            <li class="foot__sub"><a href="/build-a-box/">Build a Box</a></li>
            <li class="foot__sub"><a href="/mystery-scoop/">Mystery Scoop</a></li>
            <?= book_on_sale() ? '<li class="foot__sub"><a href="/blind-date-with-a-book/">Mystery Books</a></li>' : '' ?>

            <li class="foot__sub"><a href="/teachers-box/">Teachers Box</a></li>
          <?php endif ?>
        <?php endforeach ?>
      </ul>
    </div>
    <div>
      <p class="eyebrow">Help</p>
      <ul>
        <li><a href="/events/">Book an event</a></li>
        <li><a href="/contact/">Contact</a></li>
        <?php if (setting('email')): ?><li><a href="mailto:<?= e(setting('email')) ?>">Email us</a></li><?php endif ?>
        <li><a href="/account/">My account</a></li>
        <li><a href="/about/">Our story</a></li>
        <li><a href="/terms/">Terms &amp; returns</a></li>
        <li><a href="/privacy/">Privacy (POPIA)</a></li>
      </ul>
    </div>
  </div>
  <div class="foot__base">
    <p>We only use your details to process your order and never sell them. <a href="/privacy/">Privacy notice (POPIA)</a>.</p>
    <p>© <?= date('Y') ?> Alora · <a href="/admin/">Staff login</a> · <span class="credit">Website by NFC Software Solutions</span></p>
  </div>
</footer>

<?php
// WhatsApp, always within reach: opens a short list of ready-written messages (works without JavaScript).
$waAsk = [
    'Ask a question' => "Hi Alora! I have a question about: ",
    'Place an order' => "Hi Alora! I would like to order: ",
    'Something personalised' => "Hi Alora! I would like something personalised. My idea is: ",
    'Help me choose a gift' => "Hi Alora! I am looking for a gift. It is for: \nMy budget is about: R",
    'Delivery' => "Hi Alora! I would like to know about delivery to: ",
    'Where is my order?' => "Hi Alora! I would like to know where my order is. My order number is: ",
];
if (!empty($waAbout)) {                       // product pages: ask about this very product
    $waAsk = ['Ask about this product' => "Hi Alora! I would like to know more about: $waAbout"] + $waAsk;
}
?>
<details class="wa" data-wa>
  <summary class="wa__btn" aria-label="Chat to us on WhatsApp"><?= wa_icon() ?></summary>
  <div class="wa__box">
    <p class="wa__hi"><strong>Hi, how can we help?</strong><br>Pick one and WhatsApp opens with the message ready.</p>
    <?php foreach ($waAsk as $label => $text): ?><a href="<?= e(whatsapp_link($text)) ?>" target="_blank" rel="noopener"><?= e($label) ?></a><?php endforeach ?>
  </div>
</details>

<script>window.ALORA = { csrf: <?= json_encode(csrf_token()) ?> };</script>
<script src="<?= asset('vendor/gsap.min.js') ?>" defer></script>
<script src="<?= asset('vendor/ScrollTrigger.min.js') ?>" defer></script>
<script src="<?= asset('vendor/lenis.min.js') ?>" defer></script>
<script src="<?= asset('js/site.js') ?>" defer></script>
</body>
</html>
