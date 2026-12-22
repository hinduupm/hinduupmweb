<?php
require __DIR__ . '/inc/boot.php';

$imgs = [1 => 'door', 2 => 'temple', 3 => 'yoga', 4 => 'hospital', 5 => 'books', 6 => 'fair', 7 => 'gvn', 8 => 'prayer'];

page_start(t('seva.title'), 'seva', t('seva.sub'));
?>
<section class="page-head">
  <div class="wrap">
    <h1><?= e(t('seva.title')) ?></h1>
    <p class="sub"><?= e(t('seva.sub')) ?></p>
  </div>
</section>
<section class="section">
  <div class="wrap seva-list">
    <?php foreach ($imgs as $n => $img): ?>
      <article class="seva-row" id="seva-<?= $n ?>">
        <img src="assets/img/<?= $img ?>.webp" alt="" loading="<?= $n <= 2 ? 'eager' : 'lazy' ?>" width="720" height="480">
        <div>
          <p class="eyebrow"><?= e(t("seva.$n.s")) ?></p>
          <h2><?= e(t("seva.$n.t")) ?></h2>
          <p><?= e(t("seva.$n.d")) ?></p>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php page_end();
