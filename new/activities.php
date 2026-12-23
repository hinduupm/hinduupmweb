<?php
require __DIR__ . '/inc/boot.php';
require __DIR__ . '/inc/activities.php';

const PER_PAGE = 18;

$f = activity_filters($_GET);
$page = max(1, (int) ($_GET['page'] ?? 1));
[$rows, $more] = activity_search($f, PER_PAGE, ($page - 1) * PER_PAGE);
$facets = activity_facets($f);
$filtered = array_filter($f);

// Link to this page with some filters changed; page resets unless given.
function archive_url(array $f, array $change = []) {
    $q = array_filter(array_merge($f, ['page' => null], $change), fn($v) => $v !== null && $v !== '');
    if (isset($_GET['lang'])) {
        $q['lang'] = site_lang();
    }
    return 'activities.php' . ($q ? '?' . http_build_query($q) : '');
}

page_start(t('arch.title'), 'activities', t('arch.sub'));
?>
<section class="page-head">
  <div class="wrap">
    <h1><?= e(t('arch.title')) ?></h1>
    <p class="sub"><?= e(t('arch.sub')) ?></p>
  </div>
</section>

<section class="section archive">
  <div class="wrap">
    <form class="filters" method="get" action="activities.php">
      <?php if (isset($_GET['lang'])): ?><input type="hidden" name="lang" value="<?= e(site_lang()) ?>"><?php endif; ?>
      <label><span><?= e(t('arch.type')) ?></span>
        <select name="type">
          <option value=""><?= e(t('arch.all')) ?></option>
          <?php foreach ($facets['types'] as $ty): ?>
            <option value="<?= (int) $ty['id'] ?>" <?= $f['type'] === (int) $ty['id'] ? 'selected' : '' ?>><?= e(activity_type_label($ty['name'])) ?> (<?= (int) $ty['n'] ?>)</option>
          <?php endforeach; ?>
        </select>
      </label>
      <label><span><?= e(t('arch.district')) ?></span>
        <select name="district">
          <option value=""><?= e(t('arch.all')) ?></option>
          <?php foreach ($facets['districts'] as $d): ?>
            <option value="<?= e($d['name']) ?>" <?= $f['district'] === $d['name'] ? 'selected' : '' ?>><?= e($d['name']) ?> (<?= (int) $d['n'] ?>)</option>
          <?php endforeach; ?>
        </select>
      </label>
      <label><span><?= e(t('arch.month')) ?></span>
        <select name="month">
          <option value=""><?= e(t('arch.all')) ?></option>
          <?php foreach ($facets['months'] as $m): ?>
            <option value="<?= e($m['ym']) ?>" <?= $f['month'] === $m['ym'] ? 'selected' : '' ?>><?= e(site_month($m['ym'])) ?> (<?= (int) $m['n'] ?>)</option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="grow"><span><?= e(t('arch.search')) ?></span>
        <input type="search" name="q" value="<?= e($f['q']) ?>" maxlength="100">
      </label>
      <button class="btn" type="submit"><?= e(t('arch.go')) ?></button>
      <?php if ($filtered): ?><a class="clear" href="<?= e(archive_url(['type' => null, 'district' => null, 'month' => null, 'q' => null])) ?>"><?= e(t('arch.clear')) ?></a><?php endif; ?>
    </form>

    <?php if (!$rows): ?>
      <p class="muted empty"><?= e(t('arch.none')) ?></p>
    <?php endif; ?>
    <?php foreach (group_by_day($rows) as $date => $acts): ?>
      <h3 class="day"><?= e(site_date($date)) ?></h3>
      <div class="cards">
        <?php foreach ($acts as $a) { activity_card($a); } ?>
      </div>
    <?php endforeach; ?>

    <?php if ($more): ?>
      <p class="more-row"><a class="btn btn-line" href="<?= e(archive_url($f, ['page' => $page + 1])) ?>"><?= e(t('arch.more')) ?></a></p>
    <?php endif; ?>
  </div>
</section>
<script>
  // Apply a filter as soon as it is chosen; the button stays for search and no-JS.
  document.querySelectorAll('.filters select').forEach(function (s) {
    s.addEventListener('change', function () { s.form.submit(); });
  });
</script>
<?php page_end();
