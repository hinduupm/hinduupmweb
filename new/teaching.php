<?php
// The four teachings (வெற்றிக்கான வழிமுறைகள்), with the full text of the old
// method_N pages. The text lives in content/method-N-<lang>.html.
require __DIR__ . '/inc/boot.php';

// Page number => [home teaching key, picture]. Books (teaching 4) has its own page.
$pages = [1 => [1, null], 2 => [2, 'prayer'], 3 => [3, 'yoga'], 4 => [5, 'class']];
$n = (int) ($_GET['n'] ?? 0);
if (!isset($pages[$n])) {
    http_response_code(404);
    $n = 1;
}
[$key, $img] = $pages[$n];
$lang = site_lang();
$file = __DIR__ . "/content/method-$n-$lang.html";
if (!is_readable($file)) {
    $file = __DIR__ . "/content/method-$n-en.html";
}
// The first heading repeats the page title, so leave it out.
$body = preg_replace('~^\s*<h2>.*?</h2>~s', '', (string) file_get_contents($file), 1);

page_start(t("teach.$key.t"), 'home', t("teach.$key.d"));
?>
<section class="page-head teach-head">
  <div class="wrap">
    <p class="eyebrow"><a href="./#teachings"><?= e(t('teach.title')) ?></a> · <?= $n ?> / 4</p>
    <h1><?= e(t("teach.$key.t")) ?></h1>
    <p class="sub"><?= e(t("teach.$key.d")) ?></p>
  </div>
</section>
<section class="section">
  <div class="wrap teach-layout">
    <article class="prose" lang="<?= e($lang) ?>">
      <?php if ($img): ?>
        <img class="teach-img" src="assets/img/<?= $img ?>.webp" alt="" width="720" height="480">
      <?php else: ?>
        <div class="om-band" aria-hidden="true">ॐ</div>
      <?php endif; ?>
      <?= $body /* trusted text from content/, converted from the old pages */ ?>
      <nav class="teach-next">
        <?php if (isset($pages[$n - 1])): ?><a href="teaching.php?n=<?= $n - 1 ?>">← <?= e(t('teach.' . $pages[$n - 1][0] . '.t')) ?></a><?php else: ?><span></span><?php endif; ?>
        <?php if (isset($pages[$n + 1])): ?><a href="teaching.php?n=<?= $n + 1 ?>"><?= e(t('teach.' . $pages[$n + 1][0] . '.t')) ?> →</a><?php endif; ?>
      </nav>
    </article>
    <aside class="teach-nav panel">
      <h2><?= e(t('teach.title')) ?></h2>
      <ol>
        <?php foreach ([1 => 'teaching.php?n=1', 2 => 'teaching.php?n=2', 3 => 'teaching.php?n=3', 4 => 'books.php', 5 => 'teaching.php?n=4'] as $k => $href): ?>
          <li><a href="<?= $href ?>" <?= $k === $key ? 'aria-current="page"' : '' ?>><?= e(t("teach.$k.t")) ?></a></li>
        <?php endforeach; ?>
      </ol>
    </aside>
  </div>
</section>
<?php page_end();
