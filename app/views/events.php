<?php require_once __DIR__ . '/partials.php';
$err = fn (string $k) => isset($errors[$k]) ? '<span class="field__err" id="err-' . $k . '">' . e($errors[$k]) . '</span>' : '';
$aria = fn (string $k) => isset($errors[$k]) ? ' aria-invalid="true" aria-describedby="err-' . $k . '"' : '';
$wa = whatsapp_link('Hi Alora! I would like to book you for an event.');
?>
<section class="page-head page-head--center">
  <p class="eyebrow">Events</p>
  <h1 class="display-sm">We bring the paint, <em>you bring the people</em></h1>
  <p class="lead">Book us for a Sip and Paint, a party or a creative evening. Tell us about your day and we will send you a price. <strong>Please book your own venue, or have it at your home, and we will come to you there.</strong></p>
</section>

<section class="sec ev">
<?php if ($done): ?>
  <div class="ev__done" role="status">
    <?= olive_sprig('ev__sprig') ?>
    <h2 class="display-sm">Thank you, <em><?= e(explode(' ', $done['name'])[0]) ?></em></h2>
    <p class="lead">We have your request for a <?= e($done['type'] === 'Something else' ? 'special event' : $done['type']) ?> on <?= e(date('l j F Y', strtotime($done['day']))) ?>. We will contact you with a price and to confirm the date. The date is only booked once we have confirmed it. Please remember to book your own venue.</p>
    <p class="ev__btns"><a class="pill pill--lg" href="/shop/">Back to the shop</a> <a class="link" href="<?= e($wa) ?>" target="_blank" rel="noopener"><?= wa_icon() ?>Ask us something on WhatsApp</a></p>
  </div>
<?php else: ?>
  <form class="ev__form" method="post" action="/events/" id="book" novalidate>
    <?= csrf_field() ?>
    <?php if (isset($errors['form'])): ?><p class="field__err" role="alert"><?= e($errors['form']) ?> <a href="<?= e($wa) ?>" target="_blank" rel="noopener">Open WhatsApp</a></p>
    <?php elseif ($errors): ?><p class="field__err" role="alert">Almost there. Please check the fields marked below.</p><?php endif ?>
    <fieldset class="ev__set">
      <legend>What are you planning?</legend>
      <div class="ev__types">
        <?php foreach (EVENT_TYPES as $t => $line): ?>
          <label class="ev__type"><input type="radio" name="type" value="<?= e($t) ?>" <?= $v['type'] === $t ? 'checked' : '' ?>><strong><?= e($t) ?></strong><span><?= e($line) ?></span></label>
        <?php endforeach ?>
      </div>
      <?= $err('type') ?>
    </fieldset>
    <fieldset class="ev__set">
      <legend>When and where?</legend>
      <p class="ev__venue"><strong>You book the venue yourself.</strong> It can be a hall, a restaurant, a garden or your own home. The venue is not part of our price.</p>
      <div class="ev__grid">
        <label class="field">Date<input type="date" name="day" min="<?= e($first) ?>" value="<?= e($v['day']) ?>" required<?= $aria('day') ?>><?= $err('day') ?></label>
        <label class="field">Starting time (optional)<input type="time" name="time" value="<?= e($v['time']) ?>"<?= $aria('time') ?>><?= $err('time') ?></label>
        <label class="field">Your venue, or the town or suburb<input name="place" value="<?= e($v['place']) ?>" maxlength="200" autocomplete="address-level2" required<?= $aria('place') ?>><?= $err('place') ?></label>
        <label class="field">How many people?<input name="people" inputmode="numeric" maxlength="4" value="<?= e($v['people']) ?>"<?= $aria('people') ?>><?= $err('people') ?></label>
      </div>
    </fieldset>
    <fieldset class="ev__set">
      <legend>How do we reach you?</legend>
      <div class="ev__grid">
        <label class="field">Your name<input name="name" value="<?= e($v['name']) ?>" maxlength="120" autocomplete="name" required<?= $aria('name') ?>><?= $err('name') ?></label>
        <label class="field">Phone or WhatsApp number<input type="tel" name="phone" value="<?= e($v['phone']) ?>" maxlength="30" autocomplete="tel" required<?= $aria('phone') ?>><?= $err('phone') ?></label>
        <label class="field ev__wide">Email (optional)<input type="email" name="email" value="<?= e($v['email']) ?>" maxlength="160" autocomplete="email"<?= $aria('email') ?>><?= $err('email') ?></label>
        <label class="field ev__wide">Tell us more (optional)<textarea name="message" rows="4" maxlength="1500" placeholder="The theme, ages, what you would like to paint or make"><?= e($v['message']) ?></textarea></label>
        <label class="ev__trap" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>
      </div>
    </fieldset>
    <button class="pill pill--lg pill--block">Send my request</button>
    <p class="muted small ev__small">Sending a request is free and does not book the date yet. We only use your details to answer you. <a href="/privacy/">Privacy notice</a></p>
  </form>
  <aside class="ev__side">
    <div class="ev__art"><?= img('events/hands-painting', 'Hands painting lavender on a glass at a Sip and Paint, with pink drinks on a green checked table', '(min-width: 1000px) 34vw, 92vw') ?></div>
    <h2>How it works</h2>
    <ol class="ev__steps">
      <li><strong>You send your request</strong> with the date, the place and what you have in mind.</li>
      <li><strong>You book your own venue</strong>, like a hall, a restaurant or your home. It is not part of our price.</li>
      <li><strong>We send you a price</strong> on WhatsApp, by phone or by email, and answer your questions.</li>
      <li><strong>You pay a deposit</strong> of at least 25% of the price to book your date. It is non-refundable if you cancel, but you can move to another date that is open on our calendar.</li>
      <li><strong>We come to your venue</strong> on the day, and you enjoy it with your guests.</li>
    </ol>
    <a class="link" href="<?= e($wa) ?>" target="_blank" rel="noopener"><?= wa_icon() ?>Rather chat on WhatsApp?</a>
  </aside>
<?php endif ?>
</section>

<section class="sec evp" aria-labelledby="evp-h">
  <header class="evp__head">
    <p class="eyebrow">From our events</p>
    <h2 class="display-sm" id="evp-h">Moments we have <em>made together</em></h2>
  </header>
  <ul class="evp__grid">
    <?php foreach (EVENT_PHOTOS as $k => [$label, $alt]): ?>
      <li><?= img("events/$k", $alt, '(min-width: 900px) 23vw, 46vw', 'loading="lazy" width="600" height="750"') ?><span><?= e($label) ?></span></li>
    <?php endforeach ?>
  </ul>
</section>
