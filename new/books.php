<?php
require __DIR__ . '/inc/boot.php';
require __DIR__ . '/inc/publications.php';

$all = publications();
$langs = array_keys(PUB_LANGS);
$pick = $_GET['l'] ?? '';
if (!in_array($pick, $langs, true)) {
    $pick = '';
}
// The visitor's own language first.
$order = array_unique(array_merge([site_lang()], $langs));

page_start(t('books.title'), 'books', t('books.sub'));
?>
<section class="page-head">
  <div class="wrap">
    <h1><?= e(t('books.title')) ?></h1>
    <p class="sub"><?= e(t('books.sub')) ?></p>
  </div>
</section>
<section class="section">
  <div class="wrap">
    <article class="feature panel">
      <img src="assets/img/pubs/<?= site_lang() === 'en' ? 'en' : 'ta' ?>-gvn.webp" alt="" width="440" height="320">
      <div>
        <p class="eyebrow"><?= e(t('books.feature_label')) ?></p>
        <h2>God Is Very Near</h2>
        <p><?= e(t('books.feature_text')) ?></p>
        <a class="btn" href="<?= e(AMAZON_GVN) ?>" rel="noopener"><?= e(t('books.buy')) ?></a>
      </div>
    </article>

    <nav class="chips" aria-label="<?= e(t('books.languages')) ?>">
      <a href="books.php" <?= $pick === '' ? 'aria-current="true"' : '' ?>><?= e(t('arch.all')) ?></a>
      <?php foreach ($order as $l): ?>
        <a href="?l=<?= $l ?>" lang="<?= $l ?>" <?= $pick === $l ? 'aria-current="true"' : '' ?>><?= e(PUB_LANGS[$l]) ?></a>
      <?php endforeach; ?>
    </nav>

    <?php foreach ($order as $l): if ($pick && $pick !== $l) continue;
      $items = array_filter($all, function ($p) use ($l) { return $p[0] === $l; });
      if (!$items) continue; ?>
      <h2 class="district" lang="<?= $l ?>"><?= e(PUB_LANGS[$l]) ?></h2>
      <div class="pubs">
        <?php foreach ($items as [$lang, $kind, $cover, $title, $amazon, $file]): ?>
          <article class="pub">
            <img src="assets/img/pubs/<?= e($cover) ?>.webp" alt="" loading="lazy">
            <div>
              <span class="tag"><?= e(t("books.kind.$kind")) ?></span>
              <h3 <?= $title ? 'lang="' . ($lang === 'en' || preg_match('/^[\x20-\x7E–]+$/u', $title) ? 'en' : $lang) . '"' : '' ?>><?= e($title ?: t("books.kind.$kind") . ' · ' . PUB_LANGS[$lang]) ?></h3>
              <p>
                <?php if ($amazon): ?><a class="btn" href="<?= e($amazon) ?>" rel="noopener"><?= e(t('books.buy')) ?></a><?php endif; ?>
                <?php if ($file): ?><a class="btn btn-line" href="<?= e($file) ?>" rel="noopener"><?= e(t('books.read')) ?></a><?php endif; ?>
              </p>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php page_end();
