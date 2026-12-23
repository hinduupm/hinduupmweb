<?php
require __DIR__ . '/inc/boot.php';

// Photos from Hindu Spiritual and Service Fairs. Caption keys are in the lang files.
$fairs = [
    ['fair-jaipur-2015', 'events.ph.jaipur2015'],
    ['fair-bangalore', 'events.ph.bangalore'],
    ['fair-indore', 'events.ph.indore'],
    ['fair-jaipur', 'events.ph.jaipur'],
    ['fair-award', 'events.ph.award'],
    ['fair-students', 'events.ph.students'],
    ['fair-stall', 'events.ph.stall'],
];

page_start(t('events.title'), 'events', t('events.sub'));
?>
<section class="page-head">
  <div class="wrap">
    <h1><?= e(t('events.title')) ?></h1>
    <p class="sub"><?= e(t('events.sub')) ?></p>
  </div>
</section>
<section class="section">
  <div class="wrap">
    <div class="cards cards-2">
      <?php foreach (['kumbh', 'ganga', 'pushkar', 'hssf'] as $k): ?>
        <article class="panel event">
          <h3><?= e(t("events.$k.t")) ?></h3>
          <p class="muted"><?= e(t("events.$k.where")) ?></p>
          <p><?= e(t("events.$k.d")) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<section class="section">
  <div class="wrap">
    <h2><?= e(t('events.photos')) ?></h2>
    <div class="gallery">
      <?php foreach ($fairs as $i => [$img, $cap]): ?>
        <figure>
          <img src="assets/img/<?= $img ?>.webp" alt="" loading="<?= $i < 3 ? 'eager' : 'lazy' ?>">
          <figcaption><?= e(t($cap)) ?></figcaption>
        </figure>
      <?php endforeach; ?>
    </div>
    <p class="muted note"><?= e(t('events.more')) ?> <a href="activities.php"><?= e(t('nav.activities')) ?> →</a></p>
  </div>
</section>
<?php page_end();
