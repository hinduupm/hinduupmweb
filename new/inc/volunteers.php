<?php
// District volunteers who run annadhanam. Approvers keep the list on
// volunteers-admin.php; the public page is volunteers.php.

require_once __DIR__ . '/activities.php';

const VOLUNTEER_TABLE_SQL = "CREATE TABLE IF NOT EXISTS district_volunteers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    district VARCHAR(100) NOT NULL,
    name VARCHAR(150) NOT NULL,
    phone VARCHAR(30) NOT NULL DEFAULT '',
    role VARCHAR(150) NOT NULL DEFAULT '',
    photo VARCHAR(255) NOT NULL DEFAULT '',
    sort_order INT NOT NULL DEFAULT 0,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY district (district)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

// Responsibilities, highest first. The English name is what is saved; the
// public page shows it in the visitor's language.
const VOLUNTEER_ROLES = [
    'President' => ['ta' => 'தலைவர்', 'hi' => 'अध्यक्ष'],
    'Vice President' => ['ta' => 'துணைத் தலைவர்', 'hi' => 'उपाध्यक्ष'],
    'District President' => ['ta' => 'மாவட்டத் தலைவர்', 'hi' => 'ज़िला अध्यक्ष'],
    'Yoga Master' => ['ta' => 'யோகா மாஸ்டர்', 'hi' => 'योग मास्टर'],
    'Yoga Teacher' => ['ta' => 'யோகா ஆசிரியர்', 'hi' => 'योग शिक्षक'],
    'Volunteer' => ['ta' => 'தன்னார்வலர்', 'hi' => 'स्वयंसेवक'],
];

function volunteer_role_label($role) {
    $lang = function_exists('site_lang') ? site_lang() : 'en';
    return VOLUNTEER_ROLES[$role][$lang] ?? $role;
}

// Order inside a district: by responsibility, then the order number, then name.
function volunteer_rank($role) {
    $i = array_search($role, array_keys(VOLUNTEER_ROLES), true);
    return $i === false ? count(VOLUNTEER_ROLES) : $i;
}

// Where volunteer photos are saved, relative to the site root.
const VOLUNTEER_PHOTO_DIR = 'images/uploads/volunteers';

function volunteers_ensure_table() {
    $conn = site_db();
    if (!$conn) {
        return false;
    }
    try {
        $conn->query(VOLUNTEER_TABLE_SQL);
        return true;
    } catch (Throwable $e) {
        error_log('hinduupm new site: volunteers table: ' . $e->getMessage());
        return false;
    }
}

// Active volunteers grouped by district: ['Trichy' => [rows], ...].
function volunteers_by_district($all = false) {
    $rows = site_query('SELECT * FROM district_volunteers' . ($all ? '' : ' WHERE active = 1') . ' ORDER BY district, sort_order, name');
    usort($rows, function ($a, $b) {
        return [$a['district'], volunteer_rank($a['role']), (int) $a['sort_order'], $a['name']]
            <=> [$b['district'], volunteer_rank($b['role']), (int) $b['sort_order'], $b['name']];
    });
    $out = [];
    foreach ($rows as $r) {
        $out[$r['district']][] = $r;
    }
    return $out;
}

// "+91 97506 82449" -> "+919750682449" for tel: and WhatsApp links.
function phone_digits($phone) {
    $d = preg_replace('/\D+/', '', (string) $phone);
    if (strlen($d) === 10) {
        $d = '91' . $d;
    }
    return $d;
}

// Shrinks an uploaded photo to a 360px square WebP. Returns its path or null.
function volunteer_save_photo(array $file, $id) {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return null;
    }
    $info = @getimagesize($file['tmp_name']);
    $make = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp'][$info[2] ?? 0] ?? null;
    if (!$make || !function_exists($make) || !function_exists('imagewebp')) {
        return null;
    }
    $src = @$make($file['tmp_name']);
    if (!$src) {
        return null;
    }
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $o = (@exif_read_data($file['tmp_name'])['Orientation'] ?? 1);
        $angle = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
        if ($angle) {
            $src = imagerotate($src, $angle, 0);
        }
    }
    $w = imagesx($src);
    $h = imagesy($src);
    $side = min($w, $h);
    // Square crop, a little above the middle so faces stay in.
    $x = (int) (($w - $side) / 2);
    $y = (int) max(0, ($h - $side) * 0.3);
    $dst = imagecreatetruecolor(360, 360);
    imagecopyresampled($dst, $src, 0, 0, $x, $y, 360, 360, $side, $side);
    $root = dirname(__DIR__, 2);
    $dir = $root . '/' . VOLUNTEER_PHOTO_DIR;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        return null;
    }
    $name = VOLUNTEER_PHOTO_DIR . '/' . (int) $id . '-' . bin2hex(random_bytes(4)) . '.webp';
    $ok = imagewebp($dst, $root . '/' . $name, 78);
    imagedestroy($src);
    imagedestroy($dst);
    return $ok ? $name : null;
}

function volunteer_delete_photo($path) {
    if ($path && strpos($path, VOLUNTEER_PHOTO_DIR . '/') === 0 && strpos($path, '..') === false) {
        @unlink(dirname(__DIR__, 2) . '/' . $path);
    }
}
