<?php
// Published activities for the public pages, grouped by day.
require_once dirname(__DIR__, 2) . '/tamil_date.php';
require_once dirname(__DIR__, 2) . '/poster_thumb.php';

// Labels for the activity types, keyed by activity_types.type_name.
const ACTIVITY_TYPE_LABELS = [
    'Hospital Annadhanam'          => ['ta' => 'மருத்துவமனை அன்னதானம்', 'hi' => 'अस्पताल अन्नदान'],
    'Temple Annadhanam'            => ['ta' => 'ஆலய அன்னதானம்', 'hi' => 'मंदिर अन्नदान'],
    'Dhiyaana Sabai Annadhanam'    => ['ta' => 'தியான சபை அன்னதானம்', 'hi' => 'ध्यान सभा अन्नदान'],
    'Thai Poosam Annadhanam'       => ['ta' => 'தைப்பூச அன்னதானம்', 'hi' => 'थाई पूसम अन्नदान'],
    'Door to Door Divine Messages' => ['ta' => 'வீடு வீடாக தெய்வீக செய்திகள்', 'hi' => 'घर-घर दिव्य संदेश'],
    'Temple Divine Messages'       => ['ta' => 'ஆலய தெய்வீக வாசகங்கள்', 'hi' => 'मंदिर दिव्य संदेश'],
    'Auto/Shops Divine Stickers'   => ['ta' => 'ஆட்டோ, கடை தெய்வீக ஸ்டிக்கர்கள்', 'hi' => 'ऑटो और दुकान दिव्य स्टिकर'],
    'Yoga Classes'                 => ['ta' => 'யோகா வகுப்புகள்', 'hi' => 'योग कक्षाएँ'],
    'Meditation Classes'           => ['ta' => 'தியான வகுப்புகள்', 'hi' => 'ध्यान कक्षाएँ'],
    'Others'                       => ['ta' => 'பிற ஆன்மீகப் பணிகள்', 'hi' => 'अन्य आध्यात्मिक कार्य'],
];

const MONTHS = [
    'ta' => ['ஜனவரி', 'பிப்ரவரி', 'மார்ச்', 'ஏப்ரல்', 'மே', 'ஜூன்', 'ஜூலை', 'ஆகஸ்ட்', 'செப்டம்பர்', 'அக்டோபர்', 'நவம்பர்', 'டிசம்பர்'],
    'en' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
    'hi' => ['जनवरी', 'फ़रवरी', 'मार्च', 'अप्रैल', 'मई', 'जून', 'जुलाई', 'अगस्त', 'सितंबर', 'अक्टूबर', 'नवंबर', 'दिसंबर'],
];

function activity_type_label($name) {
    $lang = site_lang();
    return ACTIVITY_TYPE_LABELS[$name][$lang] ?? $name;
}

// "22 டிசம்பர் 2026 · மார்கழி 7" in Tamil, "22 December 2026" otherwise.
function site_date($ymd) {
    $lang = site_lang();
    [$y, $m, $d] = array_map('intval', explode('-', $ymd));
    $text = $d . ' ' . MONTHS[$lang][$m - 1] . ' ' . $y;
    if ($lang === 'ta') {
        $text .= ' · ' . tamil_date($ymd);
    }
    return $text;
}

const ACTIVITY_SELECT = "SELECT a.id, a.activity_date, a.title, a.district, a.location, a.description, a.image_url,
           a.activity_type_id, t.type_name, p.place_name,
           COALESCE(NULLIF(a.district, ''), p.place_name) AS district_name
    FROM spiritual_activities a
    LEFT JOIN activity_types t ON a.activity_type_id = t.id
    LEFT JOIN activity_place p ON p.place_id = a.activity_place_id";

// Runs a query with ? parameters and returns all rows, or [] when the
// database is down or the query fails.
function site_query($sql, $types = '', array $params = []) {
    $conn = site_db();
    if (!$conn) {
        return [];
    }
    try {
        $stmt = $conn->prepare($sql);
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    } catch (Throwable $e) {
        error_log('hinduupm new site: query failed: ' . $e->getMessage());
        return [];
    }
}

// Reads the archive filters from the query string, keeping only valid values.
function activity_filters(array $get) {
    $f = [
        'type' => isset($get['type']) && ctype_digit((string) $get['type']) ? (int) $get['type'] : null,
        'district' => trim((string) ($get['district'] ?? '')) ?: null,
        'month' => preg_match('/^\d{4}-\d{2}$/', (string) ($get['month'] ?? '')) ? $get['month'] : null,
        'q' => mb_substr(trim((string) ($get['q'] ?? '')), 0, 100) ?: null,
    ];
    return $f;
}

// WHERE clause for the filters: [sql, types, params].
function activity_where(array $f, $skip = null) {
    $sql = "a.status = 'published'";
    $types = '';
    $params = [];
    if ($f['type'] && $skip !== 'type') {
        $sql .= ' AND a.activity_type_id = ?';
        $types .= 'i';
        $params[] = $f['type'];
    }
    if ($f['district'] && $skip !== 'district') {
        $sql .= " AND COALESCE(NULLIF(a.district, ''), p.place_name) = ?";
        $types .= 's';
        $params[] = $f['district'];
    }
    if ($f['month'] && $skip !== 'month') {
        $sql .= " AND DATE_FORMAT(a.activity_date, '%Y-%m') = ?";
        $types .= 's';
        $params[] = $f['month'];
    }
    if ($f['q']) {
        $sql .= ' AND (a.title LIKE ? OR a.location LIKE ? OR a.description LIKE ? OR a.district LIKE ? OR p.place_name LIKE ?)';
        $like = '%' . addcslashes($f['q'], '%_\\') . '%';
        $types .= 'sssss';
        array_push($params, $like, $like, $like, $like, $like);
    }
    return [$sql, $types, $params];
}

// One page of matching activities, newest first: [rows, has_more].
function activity_search(array $f, $limit, $offset = 0) {
    [$where, $types, $params] = activity_where($f);
    $rows = site_query(
        ACTIVITY_SELECT . " WHERE $where ORDER BY a.activity_date DESC, a.id DESC LIMIT ? OFFSET ?",
        $types . 'ii',
        array_merge($params, [$limit + 1, $offset])
    );
    $more = count($rows) > $limit;
    return [array_slice($rows, 0, $limit), $more];
}

// Counts for the filter menus. Each menu ignores its own filter, so every
// choice in it stays visible.
function activity_facets(array $f) {
    $base = ' FROM spiritual_activities a LEFT JOIN activity_types t ON a.activity_type_id = t.id
              LEFT JOIN activity_place p ON p.place_id = a.activity_place_id WHERE ';
    [$w, $ty, $pa] = activity_where($f, 'type');
    $types = site_query("SELECT a.activity_type_id AS id, t.type_name AS name, COUNT(*) AS n $base $w AND a.activity_type_id IS NOT NULL GROUP BY a.activity_type_id, t.type_name ORDER BY n DESC", $ty, $pa);
    [$w, $ty, $pa] = activity_where($f, 'district');
    $districts = site_query("SELECT COALESCE(NULLIF(a.district, ''), p.place_name) AS name, COUNT(*) AS n $base $w GROUP BY name HAVING name IS NOT NULL ORDER BY name", $ty, $pa);
    [$w, $ty, $pa] = activity_where($f, 'month');
    $months = site_query("SELECT DATE_FORMAT(a.activity_date, '%Y-%m') AS ym, COUNT(*) AS n $base $w AND a.activity_date IS NOT NULL GROUP BY ym ORDER BY ym DESC", $ty, $pa);
    return compact('types', 'districts', 'months');
}

function group_by_day(array $rows) {
    $days = [];
    foreach ($rows as $row) {
        $days[$row['activity_date']][] = $row;
    }
    return $days;
}

// The most recent published activities, as [date => [rows]], newest first.
function recent_activities($limit = 6) {
    [$rows] = activity_search(activity_filters([]), $limit);
    return group_by_day($rows);
}

function activity_get_public($id) {
    $rows = site_query(ACTIVITY_SELECT . " WHERE a.id = ? AND a.status = 'published'", 'i', [(int) $id]);
    return $rows[0] ?? null;
}

// "December 2026" / "டிசம்பர் 2026" for a YYYY-MM value.
function site_month($ym) {
    [$y, $m] = array_map('intval', explode('-', $ym));
    return MONTHS[site_lang()][$m - 1] . ' ' . $y;
}

// Posters are stored as paths relative to the site root (images/uploads/...).
function poster_url($path) {
    if (!$path) {
        return '';
    }
    return preg_match('~^https?://~', $path) ? $path : '/' . ltrim($path, '/');
}

// Small copy for lists. Missing thumbnails are made on the spot, a few per
// page view, so older posters catch up without a separate job.
function poster_thumb_url($path) {
    static $made = 0;
    $thumb = poster_thumb_path($path);
    $root = dirname(__DIR__, 2);
    if ($thumb && is_file("$root/$thumb")) {
        return '/' . $thumb;
    }
    if ($thumb && $made < 4) {
        $made++;
        if (poster_thumb_make($path, $root)) {
            return '/' . $thumb;
        }
    }
    return poster_url($path);
}

function activity_title(array $a) {
    $place = trim(($a['location'] ?: '') . ($a['location'] && $a['place_name'] ? ', ' : '') . ($a['place_name'] ?: ''));
    return $a['title'] ?: ($place ?: activity_type_label($a['type_name'] ?? ''));
}

function activity_card(array $a) {
    $img = $a['image_url'] ? poster_thumb_url($a['image_url']) : '';
    $title = activity_title($a);
    $url = 'activity.php?id=' . (int) $a['id'];
    ?>
    <article class="card">
      <?php if ($img): ?>
        <a href="<?= e($url) ?>" tabindex="-1" aria-hidden="true"><img src="<?= e($img) ?>" alt="" loading="lazy" decoding="async" width="480" height="360"></a>
      <?php endif; ?>
      <div class="card-body">
        <?php if ($a['type_name']): ?><span class="tag"><?= e(activity_type_label($a['type_name'])) ?></span><?php endif; ?>
        <h4><a href="<?= e($url) ?>"><?= e($title) ?></a></h4>
        <?php if ($a['district_name']): ?><p class="muted"><?= e(sprintf(t('today.district'), $a['district_name'])) ?></p><?php endif; ?>
      </div>
    </article>
    <?php
}
