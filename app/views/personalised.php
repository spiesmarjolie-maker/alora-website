<?php
require_once __DIR__ . '/partials.php';
// Real pieces we have made (the owner's own photos), shown before the words (owner 14 Dec).
$work = [
    'teacher-tumbler' => ['Teacher tumbler', 'A personalised teacher tumbler that says Teach love inspire'],
    'bridesmaid-box' => ['Bridesmaid box', 'A bridesmaid proposal box with a name tumbler, hair clip and scrunchie'],
    'glitter-bookmarks' => ['Glitter bookmarks', 'Ten glitter bookmarks with verses, animals and tassels'],
    'birthday-cup' => ['Birthday cup and pen', 'A gold cup and a pen personalised for a 40th birthday'],
    'farmer-tumbler' => ['Your own design', 'A tumbler with a farm picture and the words Good morning Mr Farmer'],
    'pamper-box' => ['Packed pamper box', 'A gift box packed with pamper treats, pens and a diary'],
    'keychains' => ['Keychains', 'Engraved keychains with kind words and verses'],
    'godfather-mug' => ['Mugs', 'A white mug with the word Godfather'],
    'pray-tumbler-v2' => ['Verse tumbler', 'A glass tumbler with a message about prayer'],
    'exam-box' => ['Exam survival box', 'A yellow exam box with a tumbler, snacks and stationery'],
    'printed-cookies-v2' => ['Printed cookies', 'Cookies printed for Boss\'s Day next to a glitter gift box'],
    'chocolate-bouquet-v2' => ['Socks and chocolate bouquet', 'A black and gold bouquet of socks and chocolates'],
];
$for = ['Birthday', 'Teacher', 'Bridesmaids', 'Wedding', 'Baby', 'Mom', 'Dad', 'Friend', 'Thank you', 'Just because'];
$what = ['Tumbler', 'Mug', 'Gift box', 'Bookmark', 'Keychain', 'Cookies', 'Something else'];
$how = ['Add a name', 'Add a verse or quote', 'Use my own picture or design', 'Match my colours or theme'];
?>
<section class="page-head"><p class="eyebrow">Personalised treasures</p><h1 class="display-sm">Made <em>just for you</em></h1>
  <p class="lead">Send us your idea (a name, a verse, a colour, a design that means something) and we'll turn it into the perfect gift.</p>
  <p class="actions"><a class="pill pill--gold" href="#your-idea">Start my message</a></p></section>

<section class="sec sec--work" aria-labelledby="work-title">
  <header class="sec__head"><p class="eyebrow">Real pieces, real orders</p><h2 class="display-sm" id="work-title">See what <em>we've made</em></h2></header>
  <ul class="work">
    <?php foreach ($work as $k => [$label, $alt]): if (!is_file(PUBLIC_DIR . "/media/gallery/$k-600.webp")) continue; ?>
      <li data-reveal><a href="/media/gallery/<?= $k ?>-1200.webp" target="_blank"><?= img("gallery/$k", $alt, '(min-width: 900px) 23vw, 46vw', 'loading="lazy"') ?></a><span><?= e($label) ?></span></li>
    <?php endforeach ?>
  </ul>
</section>

<section class="sec">
  <div class="ideas">
    <div class="idea" data-reveal><h2>Tumblers &amp; mugs</h2><p>Your name, a teacher message or your own design on a tumbler, glass or mug.</p></div>
    <div class="idea" data-reveal><h2>Gift boxes</h2><p>Bridesmaid proposals, birthdays, thank-yous and pamper boxes, packed to your theme.</p></div>
    <div class="idea" data-reveal><h2>Bookmarks &amp; keychains</h2><p>Glitter bookmarks, scripture pieces and keychains with initials or words that matter.</p></div>
  </div>
</section>

<section class="sec" id="your-idea">
  <form class="wish" data-wish data-wa="<?= e(setting('whatsapp', '27817371752')) ?>">
    <header class="wish__head"><p class="eyebrow">Your idea</p><h2 class="display-sm">Pick a few things, <em>we'll write the message</em></h2>
      <p class="lead">Tap what fits. Your WhatsApp message writes itself, and you can still change it before you send it.</p></header>
    <fieldset><legend>I would like a</legend><div class="wish__opts">
      <?php foreach ($what as $i => $o): ?><label class="wish__opt"><input type="checkbox" name="what" value="<?= e($o) ?>"><span><?= e($o) ?></span></label><?php endforeach ?></div></fieldset>
    <fieldset><legend>It is for</legend><div class="wish__opts">
      <?php foreach ($for as $o): ?><label class="wish__opt"><input type="radio" name="for" value="<?= e($o) ?>"><span><?= e($o) ?></span></label><?php endforeach ?></div></fieldset>
    <fieldset><legend>Please</legend><div class="wish__opts">
      <?php foreach ($how as $o): ?><label class="wish__opt"><input type="checkbox" name="how" value="<?= e($o) ?>"><span><?= e($o) ?></span></label><?php endforeach ?></div></fieldset>
    <div class="wish__row">
      <label>The name, verse or words <small>(optional)</small><input name="words" maxlength="160" placeholder="e.g. Best teacher ever"></label>
      <label>I need it by <small>(optional)</small><input name="by" type="date" min="<?= date('Y-m-d') ?>"></label>
    </div>
    <label class="wish__msg">Your message<textarea name="msg" rows="8" data-wish-msg>Hi Alora! I would like something personalised.</textarea></label>
    <p class="wish__pic"><strong>Have a picture of your idea?</strong> Add your image and WhatsApp it to us: when WhatsApp opens, send this message, then tap the paperclip (or the camera) and choose your picture.</p>
    <p class="actions actions--center"><a class="pill pill--lg pill--gold" data-wish-send href="<?= e(whatsapp_link('Hi Alora! I would like something personalised.')) ?>" target="_blank" rel="noopener"><?= wa_icon() ?>Send my idea on WhatsApp</a></p>
  </form>
</section>
