<?php
// Approvers add, edit and remove district annadhanam volunteers here.
// Uses the same login as pendingActivities.php.
session_start();
if (empty($_SESSION['logged_in'])) {
    $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '/new/volunteers-admin.php';
    header('Location: /login.php');
    exit;
}
require __DIR__ . '/inc/boot.php';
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
            if ($district === '' || $name === '') {
                $problem = 'District and name are needed.';
            } else {
                if ($old) {
                    $stmt = $conn->prepare('UPDATE district_volunteers SET district = ?, name = ?, phone = ?, role = ?, sort_order = ?, active = ? WHERE id = ?');
                    $stmt->bind_param('ssssiii', $district, $name, $phone, $role, $sort, $active, $id);
                } else {
                    $stmt = $conn->prepare('INSERT INTO district_volunteers (district, name, phone, role, sort_order, active) VALUES (?, ?, ?, ?, ?, ?)');
                    $stmt->bind_param('ssssii', $district, $name, $phone, $role, $sort, $active);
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
$districts = array_unique(array_merge(array_keys($groups), array_column(site_query("SELECT DISTINCT COALESCE(NULLIF(a.district, ''), p.place_name) AS d FROM spiritual_activities a LEFT JOIN activity_place p ON p.place_id = a.activity_place_id"), 'd')));
$districts = array_filter($districts);
sort($districts);

page_start('Volunteers – admin', 'volunteers');
?>
<section class="page-head">
  <div class="wrap">
    <h1>District volunteers – admin</h1>
    <p class="sub">Everything here shows on the public <a href="volunteers.php">District volunteers</a> page, phone numbers included. Untick "Show on the site" to hide someone without deleting them.</p>
  </div>
</section>
<section class="section">
  <div class="wrap">
    <?php if (!$ready): ?><p class="panel empty">The database could not be reached, so the list can't be changed right now.</p><?php endif; ?>
    <?php if ($notice): ?><p class="notice ok"><?= e($notice) ?></p><?php endif; ?>
    <?php if ($problem): ?><p class="notice bad"><?= e($problem) ?></p><?php endif; ?>

    <form class="filters admin-form" method="post" enctype="multipart/form-data" action="volunteers-admin.php">
      <h2><?= $edit ? 'Edit ' . e($edit['name']) : 'Add a volunteer' ?></h2>
      <input type="hidden" name="token" value="<?= e($token) ?>">
      <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
      <label>District *<input name="district" required list="districts" value="<?= e($edit['district'] ?? '') ?>"></label>
      <datalist id="districts"><?php foreach ($districts as $d): ?><option value="<?= e($d) ?>"><?php endforeach; ?></datalist>
      <label>Name *<input name="name" required value="<?= e($edit['name'] ?? '') ?>"></label>
      <label>Phone<input name="phone" inputmode="tel" value="<?= e($edit['phone'] ?? '') ?>"></label>
      <?php $cur = $edit['role'] ?? 'Volunteer'; ?>
      <label>Responsibility
        <select name="role">
          <?php foreach (array_keys(VOLUNTEER_ROLES) as $r): ?><option <?= $cur === $r ? 'selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?>
          <?php if ($cur !== '' && !isset(VOLUNTEER_ROLES[$cur])): ?><option selected value="<?= e($cur) ?>"><?= e($cur) ?> (old entry)</option><?php endif; ?>
        </select>
      </label>
      <label>Photo<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
      <label>Order<input type="number" name="sort_order" value="<?= (int) ($edit['sort_order'] ?? 0) ?>" style="width:90px"></label>
      <label class="check"><input type="checkbox" name="active" <?= ($edit['active'] ?? 1) ? 'checked' : '' ?>> Show on the site</label>
      <?php if (!empty($edit['photo'])): ?><label class="check"><input type="checkbox" name="remove_photo"> Remove photo</label><?php endif; ?>
      <button class="btn" name="action" value="save">Save</button>
      <?php if ($edit): ?><a class="clear" href="volunteers-admin.php">Cancel</a><?php endif; ?>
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
