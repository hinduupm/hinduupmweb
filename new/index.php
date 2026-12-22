<?php
require __DIR__ . '/inc/boot.php';
require __DIR__ . '/inc/activities.php';

$days = recent_activities(9);
$today = date('Y-m-d');
$teachings = [
    1 => ['img' => null, 'url' => teaching_url(1)],
    2 => ['img' => 'prayer', 'url' => teaching_url(2)],
    3 => ['img' => 'yoga', 'url' => teaching_url(3)],
    4 => ['img' => 'books', 'url' => '/publication.html'],
    5 => ['img' => 'class', 'url' => teaching_url(4)],
];
$seva_imgs = [1 => 'door', 2 => 'temple', 3 => 'yoga', 4 => 'anna', 5 => 'books', 6 => 'fair', 7 => 'gvn', 8 => 'prayer'];

page_start('', 'home');
?>
<section class="hero">
  <img src="assets/img/hero.webp" srcset="assets/img/hero-900.webp 900w, assets/img/hero.webp 1600w" sizes="100vw" alt="" fetchpriority="high" width="1600" height="1200">
  <div class="wrap hero-text">
    <p class="eyebrow"><?= e(t('home.mantra_label')) ?> · <?= e(site_date($today)) ?></p>
    <h1><?= e(t('home.mantra')) ?></h1>
    <p><?= e(t('home.intro')) ?></p>
    <p class="actions"><a class="btn" href="#today"><?= e(t('home.btn_today')) ?></a> <a class="btn btn-line" href="about.php"><?= e(t('home.btn_about')) ?></a></p>
  </div>
</section>

<div class="wrap">
  <dl class="stats">
    <?php for ($i = 1; $i <= 4; $i++): ?>
      <div><dt><?= e(t("stat.$i.n")) ?></dt><dd><?= e(t("stat.$i.l")) ?></dd></div>
    <?php endfor; ?>
  </dl>
</div>

<section class="section">
  <div class="wrap">
    <h2><?= e(t('teach.title')) ?></h2>
    <p class="sub"><?= e(t('teach.sub')) ?></p>
    <div class="teachings">
      <?php foreach ($teachings as $n => $tc): ?>
        <a class="teaching" href="<?= e($tc['url']) ?>">
          <?php if ($tc['img']): ?>
            <img src="assets/img/<?= $tc['img'] ?>.webp" alt="" loading="lazy" width="360" height="200">
          <?php else: ?>
            <span class="om-tile"><?= e(t('home.mantra')) ?></span>
          <?php endif; ?>
          <span class="teaching-body">
            <b><?= e(t("teach.$n.t")) ?></b>
            <span><?= e(t("teach.$n.d")) ?></span>
            <span class="more"><?= e(t('teach.more')) ?></span>
          </span>
        </a>
      <?php endforeach; ?>
    </div>
    <div class="mission">
      <?php for ($i = 1; $i <= 3; $i++): ?>
        <p><small><?= e(t("mission.$i.h")) ?></small><?= e(t("mission.$i.t")) ?></p>
      <?php endfor; ?>
    </div>
  </div>
</section>

<section class="section" id="today">
  <div class="wrap">
    <div class="section-head">
      <h2><?= e(t('today.title')) ?></h2>
      <a href="/viewactivities.php"><?= e(t('today.all')) ?></a>
    </div>
    <?php if (!$days): ?>
      <p class="muted"><?= e(t('today.none')) ?></p>
    <?php endif; ?>
    <?php foreach ($days as $date => $acts): ?>
      <h3 class="day"><?= e(site_date($date)) ?></h3>
      <div class="cards">
        <?php foreach ($acts as $a) { activity_card($a); } ?>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="section-head">
      <h2><?= e(t('seva.title')) ?></h2>
      <a href="seva.php"><?= e(t('nav.seva')) ?> →</a>
    </div>
    <div class="seva-grid">
      <?php foreach ($seva_imgs as $n => $img): ?>
        <a class="seva" href="seva.php#seva-<?= $n ?>">
          <img src="assets/img/<?= $img ?>.webp" alt="" loading="lazy" width="72" height="72">
          <span><b><?= e(t("seva.$n.t")) ?></b><small><?= e(t("seva.$n.s")) ?></small></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="section-head">
      <h2><?= e(t('videos.title')) ?></h2>
      <a href="https://www.youtube.com/@godisverynear">YouTube →</a>
    </div>
    <div class="videos">
      <a class="video" href="https://www.youtube.com/@godisverynear"><img src="assets/img/gvn.webp" alt="GodIsVeryNear" loading="lazy" width="720" height="405"><span>GodIsVeryNear</span></a>
      <a class="video" href="https://www.youtube.com/channel/UCnB_TsbRvtXbI6mPFtuRlsw"><img src="assets/img/dt.webp" alt="DheiveegaThendral" loading="lazy" width="720" height="405"><span>DheiveegaThendral</span></a>
    </div>
  </div>
</section>
<?php page_end();
