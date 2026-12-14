<h1>About page</h1>
<p class="muted">Add photos of yourself and tell people who you are and why you started Alora. It shows on the <a href="/about/" target="_blank" rel="noopener">About page</a> under the first part of the story. With nothing filled in, that part is simply left out.</p>
<div class="cols">
  <form class="panel stack" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <h2>Your words</h2>
    <label>A few short paragraphs <small class="muted">leave an empty line between paragraphs</small>
      <textarea name="about_me" rows="12" maxlength="3000" placeholder="Hi, I'm ... and I'm the heart behind Alora.

I started Alora in 2025 because ...

What I love most about it is ..."><?= e($text) ?></textarea></label>
    <label>Add photos <small class="muted">JPG or PNG, up to <?= ABOUT_MAX ?> in total. Upright photos in soft daylight look best.</small>
      <input type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp"></label>
    <button class="btn btn--lg">Save</button>
  </form>
  <section class="panel">
    <h2>Photos on the page</h2>
    <?php if (!$photos): ?><p class="muted">No photos yet.</p><?php endif ?>
    <div class="about-photos">
      <?php foreach ($photos as $i => $p): ?>
        <form method="post"><?= csrf_field() ?><img src="/media/<?= e($p) ?>-600.webp" alt="Photo <?= $i + 1 ?>">
          <button class="btn btn--ghost" name="remove" value="<?= e($p) ?>">Remove</button></form>
      <?php endforeach ?>
    </div>
  </section>
</div>
