<?php
// Published activities for the public pages, grouped by day.
require_once dirname(__DIR__, 2) . '/tamil_date.php';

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

// The most recent published activities, as [date => [rows]], newest first.
function recent_activities($limit = 6) {
    $conn = site_db();
    if (!$conn) {
        // Local preview without a database: HINDUUPM_DEMO_ACTIVITIES names a JSON file of rows.
        $demo = getenv('HINDUUPM_DEMO_ACTIVITIES');
        $rows = $demo && is_readable($demo) ? json_decode(file_get_contents($demo), true) : [];
        $days = [];
        foreach (array_slice($rows, 0, $limit) as $row) {
            $days[$row['activity_date']][] = $row;
        }
        return $days;
    }
    try {
        $stmt = $conn->prepare(
            "SELECT a.id, a.activity_date, a.title, a.district, a.location, a.description, a.image_url,
                    t.type_name, p.place_name
             FROM spiritual_activities a
             LEFT JOIN activity_types t ON a.activity_type_id = t.id
             LEFT JOIN activity_place p ON p.place_id = a.activity_place_id
             WHERE a.status = 'published'
             ORDER BY a.activity_date DESC, a.id DESC
             LIMIT ?"
        );
        $stmt->bind_param('i', $limit);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    } catch (Throwable $e) {
        error_log('hinduupm new site: activities query failed: ' . $e->getMessage());
        return [];
    }
    $days = [];
    foreach ($rows as $row) {
        $days[$row['activity_date']][] = $row;
    }
    return $days;
}

// Posters are stored as paths relative to the site root (images/uploads/...).
function poster_url($path) {
    if (!$path) {
        return '';
    }
    return preg_match('~^https?://~', $path) ? $path : '/' . ltrim($path, '/');
}

function activity_card(array $a) {
    $img = poster_url($a['image_url']);
    $place = trim(($a['location'] ?: '') . ($a['location'] && $a['place_name'] ? ', ' : '') . ($a['place_name'] ?: ''));
    $title = $a['title'] ?: $place;
    $district = $a['district'] ?: $a['place_name'];
    ?>
    <article class="card">
      <?php if ($img): ?>
        <a href="<?= e($img) ?>" aria-label="<?= e(t('today.poster')) ?>"><img src="<?= e($img) ?>" alt="<?= e($title) ?>" loading="lazy" decoding="async" width="400" height="300"></a>
      <?php endif; ?>
      <div class="card-body">
        <?php if ($a['type_name']): ?><span class="tag"><?= e(activity_type_label($a['type_name'])) ?></span><?php endif; ?>
        <h4><?= e($title) ?></h4>
        <?php if ($district): ?><p class="muted"><?= e(sprintf(t('today.district'), $district)) ?></p><?php endif; ?>
      </div>
    </article>
    <?php
}
