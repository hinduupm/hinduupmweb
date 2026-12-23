<?php
require __DIR__ . '/inc/boot.php';

page_start(t('about.title'), 'about', t('about.lead'));
?>
<section class="page-head">
  <div class="wrap">
    <h1><?= e(t('about.title')) ?></h1>
  </div>
</section>
<section class="section">
  <div class="wrap split">
    <div class="prose">
      <p class="lead"><?= e(t('about.lead')) ?></p>
      <p><?= e(t('about.goal')) ?></p>
      <p><?= e(t('about.volunteers')) ?></p>
      <div class="mission mission-stack">
        <?php for ($i = 1; $i <= 3; $i++): ?>
          <p><small><?= e(t("mission.$i.h")) ?></small><?= e(t("mission.$i.t")) ?></p>
        <?php endfor; ?>
      </div>
    </div>
    <img class="rounded" src="assets/img/office.webp" alt="" width="900" height="600">
  </div>
</section>
<section class="section">
  <div class="wrap">
    <h2><?= e(t('about.reach')) ?></h2>
    <dl class="stats">
      <?php for ($i = 1; $i <= 4; $i++): ?>
        <div><dt><?= e(t("stat.$i.n")) ?></dt><dd><?= e(t("stat.$i.l")) ?></dd></div>
      <?php endfor; ?>
    </dl>
  </div>
</section>
<section class="section">
  <div class="wrap">
    <h2><?= e(t('about.offices')) ?></h2>
    <div class="cards cards-2">
      <div class="panel"><h3><?= e(t('contact.office_new_h')) ?></h3><p><?= e(t('contact.office_new')) ?></p></div>
      <div class="panel"><h3><?= e(t('contact.office_old_h')) ?></h3><p><?= e(t('contact.office_old')) ?></p></div>
    </div>
  </div>
</section>
<?php page_end();
