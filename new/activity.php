<?php
require __DIR__ . '/inc/boot.php';
require __DIR__ . '/inc/activities.php';

$a = activity_get_public($_GET['id'] ?? 0);
if (!$a) {
    http_response_code(404);
    page_start(t('arch.title'), 'activities');
    ?>
    <section class="page-head"><div class="wrap">
      <p class="muted"><?= e(t('act.missing')) ?></p>
      <p><a class="btn" href="activities.php"><?= e(t('act.back')) ?></a></p>
    </div></section>
    <?php
    page_end();
    exit;
}

$title = activity_title($a);
$type = $a['type_name'] ? activity_type_label($a['type_name']) : '';
$poster = poster_url($a['image_url']);
$page_url = 'https://hinduupm.org/new/activity.php?id=' . (int) $a['id'];
$share_text = trim(($type ? "$type: " : '') . $title . ($a['district_name'] ? ', ' . $a['district_name'] : ''));
$summary = mb_substr(trim($a['description'] ?: $share_text), 0, 200);

$related = [];
if ($a['district_name']) {
    [$related] = activity_search(['type' => null, 'district' => $a['district_name'], 'month' => null, 'q' => null], 4);
    $related = array_values(array_filter($related, fn($r) => (int) $r['id'] !== (int) $a['id']));
    $related = array_slice($related, 0, 3);
}

page_start($title, 'activities', $summary, $poster ? 'https://hinduupm.org' . $poster : '');
?>
<section class="section">
  <div class="wrap">
    <p><a class="back" href="activities.php"><?= e(t('act.back')) ?></a></p>
    <article class="activity">
      <?php if ($poster): ?>
        <a class="poster" href="<?= e($poster) ?>"><img src="<?= e($poster) ?>" alt="<?= e($title) ?>" width="800" height="1000"></a>
      <?php endif; ?>
      <div class="activity-info">
        <?php if ($type): ?><span class="tag"><?= e($type) ?></span><?php endif; ?>
        <h1><?= e($title) ?></h1>
        <dl class="facts">
          <?php if ($a['activity_date']): ?><dt><?= e(t('act.date')) ?></dt><dd><?= e(site_date($a['activity_date'])) ?></dd><?php endif; ?>
          <?php if ($a['location']): ?><dt><?= e(t('act.place')) ?></dt><dd><?= e($a['location']) ?></dd><?php endif; ?>
          <?php if ($a['district_name']): ?><dt><?= e(t('arch.district')) ?></dt><dd><a href="activities.php?district=<?= e(urlencode($a['district_name'])) ?>"><?= e($a['district_name']) ?></a></dd><?php endif; ?>
        </dl>
        <?php if ($a['description']): ?><p class="desc"><?= nl2br(e($a['description'])) ?></p><?php endif; ?>
        <p class="share">
          <b><?= e(t('act.share')) ?>:</b>
          <a class="btn btn-share" href="https://wa.me/?text=<?= e(rawurlencode($share_text . ' ' . $page_url)) ?>" target="_blank" rel="noopener">WhatsApp</a>
          <a class="btn btn-share" href="https://x.com/intent/post?text=<?= e(rawurlencode($share_text)) ?>&amp;url=<?= e(rawurlencode($page_url)) ?>" target="_blank" rel="noopener">X</a>
          <?php if ($poster): ?><a class="btn btn-line" href="<?= e($poster) ?>"><?= e(t('act.poster')) ?></a><?php endif; ?>
        </p>
      </div>
    </article>

    <?php if ($related): ?>
      <h2 class="related-head"><?= e(t('act.related')) ?></h2>
      <div class="cards">
        <?php foreach ($related as $r) { activity_card($r); } ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php page_end();
