<?php
// Approvers add, edit and remove district annadhanam volunteers here.
// Uses the same login as pendingActivities.php.
require_once __DIR__ . '/inc/boot.php';
volunteers_hidden_exit();
session_start();
if (empty($_SESSION['logged_in'])) {
    $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '/new/volunteers-admin.php';
    header('Location: /login.php');
    exit;
}
require __DIR__ . '/inc/volunteers.php';

if (empty($_SESSION['vol_token'])) {
    $_SESSION['vol_token'] = bin2hex(random_bytes(16));
}
$token = $_SESSION['vol_token'];
$ready = volunteers_ensure_table();
$conn = site_db();
$notice = '';
$problem = '';

if ($ready && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($token, (string) ($_POST['token'] ?? ''))) {
        $problem = 'The form expired. Please try again.';
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $action = $_POST['action'] ?? 'save';
        $old = $id ? (site_query('SELECT * FROM district_volunteers WHERE id = ?', 'i', [$id])[0] ?? null) : null;
        if ($action === 'delete' && $old) {
            $stmt = $conn->prepare('DELETE FROM district_volunteers WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            volunteer_delete_photo($old['photo']);
            $notice = 'Removed ' . $old['name'] . '.';
        } elseif ($action === 'save') {
            $district = trim((string) ($_POST['district'] ?? ''));
            $name = trim((string) ($_POST['name'] ?? ''));
            $phone = trim((string) ($_POST['phone'] ?? ''));
            $role = trim((string) ($_POST['role'] ?? ''));
            $sort = (int) ($_POST['sort_order'] ?? 0);
            $active = isset($_POST['active']) ? 1 : 0;
            // Aadhaar: spaces and dashes are allowed while typing. When editing,
            // a blank box keeps the number already saved.
            $aadhaar = preg_replace('/[\s-]+/', '', (string) ($_POST['aadhaar'] ?? ''));
            if ($aadhaar === '' && $old) {
                $aadhaar = (string) $old['aadhaar'];
            }
            $blood = (string) ($_POST['blood_group'] ?? '');
            $address = trim((string) ($_POST['address'] ?? ''));
            $missing = [];
            foreach (['District' => $district, 'Name' => $name, 'Aadhaar number' => $aadhaar, 'Blood group' => $blood, 'Address' => $address] as $label => $value) {
                if ($value === '') {
                    $missing[] = $label;
                }
            }
            $phone_ok = $phone === '' ? '' : phone_normalize($phone);
            if (!$missing && $phone_ok === null) {
                $problem = 'The phone number is not valid. Use a 10-digit number, digits only, for example 97506 82449.';
            } elseif (!$missing && !isset(TN_DISTRICTS[$district]) && $district !== ($old['district'] ?? null)) {
                $problem = 'Choose a district from the list.';
            } elseif ($missing) {
                $problem = 'Please fill in: ' . implode(', ', $missing) . '.';
            } elseif (!aadhaar_valid($aadhaar)) {
                $problem = 'The Aadhaar number is not valid. Check the 12 digits.';
            } elseif (!in_array($blood, VOLUNTEER_BLOOD_GROUPS, true)) {
                $problem = 'Choose a blood group from the list.';
            } elseif (site_query('SELECT id FROM district_volunteers WHERE aadhaar = ? AND id <> ?', 'si', [$aadhaar, $id])) {
                $problem = 'A volunteer with this Aadhaar number is already on the list.';
            } else {
                $phone = $phone_ok;
                if ($old) {
                    $stmt = $conn->prepare('UPDATE district_volunteers SET district = ?, name = ?, phone = ?, role = ?, sort_order = ?, active = ?, aadhaar = ?, blood_group = ?, address = ? WHERE id = ?');
                    $stmt->bind_param('ssssiisssi', $district, $name, $phone, $role, $sort, $active, $aadhaar, $blood, $address, $id);
                } else {
                    $stmt = $conn->prepare('INSERT INTO district_volunteers (district, name, phone, role, sort_order, active, aadhaar, blood_group, address) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
                    $stmt->bind_param('ssssiisss', $district, $name, $phone, $role, $sort, $active, $aadhaar, $blood, $address);
                }
                $stmt->execute();
                $id = $old ? $id : $conn->insert_id;
                $notice = 'Saved ' . $name . '.';
                if (!empty($_FILES['photo']['name'])) {
                    $photo = volunteer_save_photo($_FILES['photo'], $id);
                    if ($photo) {
                        $stmt = $conn->prepare('UPDATE district_volunteers SET photo = ? WHERE id = ?');
                        $stmt->bind_param('si', $photo, $id);
                        $stmt->execute();
                        volunteer_delete_photo($old['photo'] ?? '');
                    } else {
                        $problem = 'The photo could not be read. Use a JPG, PNG or WebP picture.';
                    }
                } elseif (isset($_POST['remove_photo']) && $old) {
                    $conn->query('UPDATE district_volunteers SET photo = \'\' WHERE id = ' . (int) $id);
                    volunteer_delete_photo($old['photo']);
                }
            }
        }
    }
}

$groups = $ready ? volunteers_by_district(true) : [];
$edit = isset($_GET['edit']) ? (site_query('SELECT * FROM district_volunteers WHERE id = ?', 'i', [(int) $_GET['edit']])[0] ?? null) : null;
// A save that failed: show the form again with what was typed (the Aadhaar
// number is typed again, so it is never written back into the page).
if ($problem && ($_POST['action'] ?? '') === 'save') {
    $edit = ($old ?? []) ?: ['id' => 0, 'aadhaar' => '', 'photo' => ''];
    foreach (['district', 'name', 'phone', 'role', 'sort_order', 'blood_group', 'address'] as $f) {
        $edit[$f] = trim((string) ($_POST[$f] ?? ''));
    }
    $edit['active'] = isset($_POST['active']) ? 1 : 0;
}

page_start('Volunteers – admin', 'volunteers');
?>
<section class="page-head">
  <div class="wrap">
    <h1>Hindu UPM Volunteers – admin</h1>
    <p class="sub">Name, photo, phone and responsibility show on the public <a href="volunteers.php">District volunteers</a> page. Aadhaar, blood group and address are kept private: only approvers see them here, and the Aadhaar number only as its last 4 digits. Untick "Show on the site" to hide someone without deleting them.</p>
  </div>
</section>
<section class="section">
  <div class="wrap">
    <?php if (!$ready): ?><p class="panel empty">The database could not be reached, so the list can't be changed right now.</p><?php endif; ?>
    <?php if ($notice): ?><p class="notice ok"><?= e($notice) ?></p><?php endif; ?>
    <?php if ($problem): ?><p class="notice bad"><?= e($problem) ?></p><?php endif; ?>

    <form class="filters admin-form" method="post" enctype="multipart/form-data" action="volunteers-admin.php">
      <h2><?= !empty($edit['id']) ? 'Edit ' . e($edit['name']) : 'Add a volunteer' ?></h2>
      <input type="hidden" name="token" value="<?= e($token) ?>">
      <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
      <label>Name *<input name="name" required value="<?= e($edit['name'] ?? '') ?>"></label>
      <label>Phone<input name="phone" type="tel" inputmode="tel" maxlength="16" pattern="[0-9+ ().\-]{10,16}" title="10-digit phone number, digits only" placeholder="97506 82449" value="<?= e($edit['phone'] ?? '') ?>"></label>
      <label>Aadhaar number *<input name="aadhaar" inputmode="numeric" autocomplete="off" maxlength="14" pattern="[2-9][0-9]{3}[ -]?[0-9]{4}[ -]?[0-9]{4}" title="12 digits" <?= empty($edit['aadhaar']) ? 'required placeholder="1234 5678 9012"' : 'placeholder="' . e(aadhaar_masked($edit['aadhaar'])) . ' (leave blank to keep)"' ?>></label>
      <?php $bg = $edit['blood_group'] ?? ''; ?>
      <label>Blood group *
        <select name="blood_group" required>
          <option value="">Choose</option>
          <?php foreach (VOLUNTEER_BLOOD_GROUPS as $g): ?><option <?= $bg === $g ? 'selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?>
        </select>
      </label>
      <span class="row-break"></span>
      <?php $dist = $edit['district'] ?? ''; ?>
      <label>District *
        <select name="district" required>
          <option value="">Choose</option>
          <?php foreach (TN_DISTRICTS as $d => $names): ?><option value="<?= e($d) ?>" <?= $dist === $d ? 'selected' : '' ?>><?= e($d) ?> – <?= e($names['ta']) ?></option><?php endforeach; ?>
          <?php if ($dist !== '' && !isset(TN_DISTRICTS[$dist])): ?><option selected value="<?= e($dist) ?>"><?= e($dist) ?> (old entry)</option><?php endif; ?>
        </select>
      </label>
      <?php $cur = $edit['role'] ?? 'Volunteer'; ?>
      <label>Responsibility
        <select name="role">
          <?php foreach (array_keys(VOLUNTEER_ROLES) as $r): ?><option <?= $cur === $r ? 'selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?>
          <?php if ($cur !== '' && !isset(VOLUNTEER_ROLES[$cur])): ?><option selected value="<?= e($cur) ?>"><?= e($cur) ?> (old entry)</option><?php endif; ?>
        </select>
      </label>
      <label>Photo<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
      <label>Order<input type="number" name="sort_order" value="<?= (int) ($edit['sort_order'] ?? 0) ?>" style="width:90px"></label>
      <label class="grow full">Address *<textarea name="address" required rows="3"><?= e($edit['address'] ?? '') ?></textarea></label>
      <label class="check"><input type="checkbox" name="active" <?= ($edit['active'] ?? 1) ? 'checked' : '' ?>> Show on the site</label>
      <?php if (!empty($edit['photo'])): ?><label class="check"><input type="checkbox" name="remove_photo"> Remove photo</label><?php endif; ?>
      <button class="btn" name="action" value="save">Save</button>
      <?php if (!empty($edit['id'])): ?><a class="clear" href="volunteers-admin.php">Cancel</a><?php endif; ?>
    </form>

    <?php foreach ($groups as $district => $people): ?>
      <h2 class="district"><?= e($district) ?></h2>
      <div class="people">
        <?php foreach ($people as $p): ?>
          <article class="person<?= $p['active'] ? '' : ' hidden-person' ?>">
            <?php if ($p['photo']): ?><img src="/<?= e($p['photo']) ?>" alt="" width="120" height="120"><?php else: ?><span class="avatar"><?= e(mb_substr($p['name'], 0, 1)) ?></span><?php endif; ?>
            <div>
              <h3><?= e($p['name']) ?><?= $p['active'] ? '' : ' (hidden)' ?></h3>
              <p class="muted"><?= e($p['phone']) ?><?= $p['role'] ? ' · ' . e($p['role']) : '' ?></p>
              <p class="private"><?php if ($p['blood_group']): ?><b><?= e($p['blood_group']) ?></b> · <?php endif; ?><?= $p['aadhaar'] ? 'Aadhaar ' . e(aadhaar_masked($p['aadhaar'])) : '<span class="warn">Aadhaar, blood group or address missing</span>' ?></p>
              <?php if (!empty($p['address'])): ?><p class="private"><?= nl2br(e($p['address'])) ?></p><?php endif; ?>
              <div class="contact-links">
                <a href="?edit=<?= (int) $p['id'] ?>">Edit</a>
                <form method="post" action="volunteers-admin.php" onsubmit="return confirm('Remove <?= e(addslashes($p['name'])) ?>?')" style="display:inline">
                  <input type="hidden" name="token" value="<?= e($token) ?>">
                  <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                  <button class="link-btn" name="action" value="delete">Remove</button>
                </form>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php page_end();
