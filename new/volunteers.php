<?php
require __DIR__ . '/inc/boot.php';
volunteers_hidden_exit();
require __DIR__ . '/inc/volunteers.php';

$groups = volunteers_by_district();

page_start(t('vol.title'), 'volunteers', t('vol.sub'));
?>
<section class="page-head">
  <div class="wrap">
    <h1><?= e(t('vol.title')) ?></h1>
    <p class="sub"><?= e(t('vol.sub')) ?></p>
  </div>
</section>
<section class="section">
  <div class="wrap">
    <?php if (!$groups): ?>
      <p class="panel empty"><?= e(t('vol.empty')) ?></p>
    <?php else: ?>
      <nav class="chips" aria-label="<?= e(t('vol.districts')) ?>">
        <?php foreach (array_keys($groups) as $i => $d): ?>
          <a href="#d<?= $i ?>"><?= e(district_label($d)) ?> <span><?= count($groups[$d]) ?></span></a>
        <?php endforeach; ?>
      </nav>
      <?php $i = 0; foreach ($groups as $district => $people): ?>
        <h2 class="district" id="d<?= $i++ ?>"><?= e(district_label($district)) ?></h2>
        <div class="people">
          <?php foreach ($people as $p): $d = phone_digits($p['phone']); ?>
            <article class="person">
              <?php if ($p['photo']): ?>
                <img src="/<?= e($p['photo']) ?>" alt="" width="120" height="120" loading="lazy">
              <?php else: ?>
                <span class="avatar" aria-hidden="true"><?= e(mb_substr($p['name'], 0, 1)) ?></span>
              <?php endif; ?>
              <div>
                <h3><?= e($p['name']) ?></h3>
                <?php if ($p['role']): ?><p class="role"><?= e(volunteer_role_label($p['role'])) ?></p><?php endif; ?>
                <?php if ($d): ?>
                  <p class="contact-links">
                    <a href="tel:+<?= e($d) ?>">📞 <?= e($p['phone']) ?></a>
                    <a href="https://wa.me/<?= e($d) ?>" rel="noopener">WhatsApp</a>
                  </p>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
    <p class="muted note"><?= e(t('vol.join')) ?> <a href="contact.php"><?= e(t('nav.contact')) ?> →</a></p>
  </div>
</section>
<?php page_end();
