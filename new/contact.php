<?php
require __DIR__ . '/inc/boot.php';

page_start(t('contact.title'), 'contact');
?>
<section class="page-head">
  <div class="wrap">
    <h1><?= e(t('contact.title')) ?></h1>
  </div>
</section>
<section class="section">
  <div class="wrap cards cards-2">
    <div class="panel">
      <h2><?= e(t('contact.office_new_h')) ?></h2>
      <p><?= e(t('contact.office_new')) ?></p>
      <p><b><?= e(t('contact.phone')) ?>:</b> <a href="tel:+919750682449">+91 97506 82449</a><br>
         <b><?= e(t('contact.email')) ?>:</b> <a href="mailto:hinduupm@gmail.com">hinduupm@gmail.com</a></p>
      <p><b><?= e(t('contact.prayer')) ?>:</b> <a href="tel:+918248009953">+91 82480 09953</a></p>
      <h3><?= e(t('contact.office_old_h')) ?></h3>
      <p><?= e(t('contact.office_old')) ?></p>
    </div>
    <div class="panel" id="donate">
      <h2><?= e(t('contact.donate')) ?></h2>
      <p><?= e(t('contact.donate_text')) ?></p>
      <div class="donate">
        <img src="assets/img/qr.webp" alt="UPI QR" width="200" height="200" loading="lazy">
        <dl class="bank">
          <dt>UPI</dt><dd>9750682449@upi</dd>
          <dt><?= e(t('contact.bank')) ?></dt><dd>Indian Bank</dd>
          <dt><?= e(t('contact.branch')) ?></dt><dd>Palani</dd>
          <dt><?= e(t('contact.account')) ?></dt><dd>6657854883</dd>
          <dt><?= e(t('contact.account_name')) ?></dt><dd>Hindu United Progressive Movement</dd>
          <dt>IFSC</dt><dd>IDIB000P014</dd>
        </dl>
      </div>
    </div>
  </div>
</section>
<?php page_end();
