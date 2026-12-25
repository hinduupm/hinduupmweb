<?php
require __DIR__ . '/inc/boot.php';
require __DIR__ . '/inc/youtube.php';

page_start(t('videos.title'), 'videos', t('videos.sub'));
?>
<section class="page-head">
  <div class="wrap">
    <h1><?= e(t('videos.title')) ?></h1>
    <p class="sub"><?= e(t('videos.sub')) ?></p>
  </div>
</section>
<?php foreach (yt_channels_for_lang(site_lang()) as $key => $c): $videos = yt_latest($key); ?>
<section class="section" id="<?= e($key) ?>">
  <div class="wrap">
    <div class="section-head">
      <h2><?= e($c['name']) ?></h2>
      <a href="<?= e(yt_channel_url($c)) ?>?sub_confirmation=1" rel="noopener"><?= e(t('videos.subscribe')) ?> →</a>
    </div>
    <p class="muted"><?= e(t("videos.$key")) ?></p>
    <?php if ($videos): ?>
      <div class="yt-grid"><?php foreach ($videos as $v) { echo yt_tile($v); } ?></div>
    <?php else: ?>
      <div class="videos"><a class="video" href="<?= e(yt_channel_url($c)) ?>"><img src="assets/img/<?= e($c['img'] ?? $key) ?>.webp" alt="<?= e($c['name']) ?>" loading="lazy" width="720" height="405"><span><?= e(t('videos.open')) ?></span></a></div>
    <?php endif; ?>
  </div>
</section>
<?php endforeach; ?>
<?php page_end();
