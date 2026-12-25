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
    aadhaar CHAR(12) NOT NULL DEFAULT '',
    blood_group VARCHAR(4) NOT NULL DEFAULT '',
    address TEXT NULL,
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
    'Volunteer' => ['ta' => 'திருத்தொண்டர்', 'hi' => 'स्वयंसेवक'],
];

// The 38 districts of Tamil Nadu, A to Z. The English name is what is saved;
// the public page shows it in the visitor's language.
const TN_DISTRICTS = [
    'Ariyalur' => ['ta' => 'அரியலூர்', 'hi' => 'अरियलूर'],
    'Chengalpattu' => ['ta' => 'செங்கல்பட்டு', 'hi' => 'चेंगलपट्टू'],
    'Chennai' => ['ta' => 'சென்னை', 'hi' => 'चेन्नई'],
    'Coimbatore' => ['ta' => 'கோயம்புத்தூர்', 'hi' => 'कोयंबटूर'],
    'Cuddalore' => ['ta' => 'கடலூர்', 'hi' => 'कडलूर'],
    'Dharmapuri' => ['ta' => 'தருமபுரி', 'hi' => 'धर्मपुरी'],
    'Dindigul' => ['ta' => 'திண்டுக்கல்', 'hi' => 'डिंडीगुल'],
    'Erode' => ['ta' => 'ஈரோடு', 'hi' => 'ईरोड'],
    'Kallakurichi' => ['ta' => 'கள்ளக்குறிச்சி', 'hi' => 'कल्लाकुरिची'],
    'Kanchipuram' => ['ta' => 'காஞ்சிபுரம்', 'hi' => 'कांचीपुरम'],
    'Kanniyakumari' => ['ta' => 'கன்னியாகுமரி', 'hi' => 'कन्याकुमारी'],
    'Karur' => ['ta' => 'கரூர்', 'hi' => 'करूर'],
    'Krishnagiri' => ['ta' => 'கிருஷ்ணகிரி', 'hi' => 'कृष्णगिरि'],
    'Madurai' => ['ta' => 'மதுரை', 'hi' => 'मदुरै'],
    'Mayiladuthurai' => ['ta' => 'மயிலாடுதுறை', 'hi' => 'मयिलादुथुरै'],
    'Nagapattinam' => ['ta' => 'நாகப்பட்டினம்', 'hi' => 'नागपट्टिनम'],
    'Namakkal' => ['ta' => 'நாமக்கல்', 'hi' => 'नामक्कल'],
    'Nilgiris' => ['ta' => 'நீலகிரி', 'hi' => 'नीलगिरि'],
    'Perambalur' => ['ta' => 'பெரம்பலூர்', 'hi' => 'पेरम्बलूर'],
    'Pudukkottai' => ['ta' => 'புதுக்கோட்டை', 'hi' => 'पुदुक्कोट्टई'],
    'Ramanathapuram' => ['ta' => 'இராமநாதபுரம்', 'hi' => 'रामनाथपुरम'],
    'Ranipet' => ['ta' => 'இராணிப்பேட்டை', 'hi' => 'रानीपेट'],
    'Salem' => ['ta' => 'சேலம்', 'hi' => 'सेलम'],
    'Sivaganga' => ['ta' => 'சிவகங்கை', 'hi' => 'शिवगंगा'],
    'Tenkasi' => ['ta' => 'தென்காசி', 'hi' => 'तेनकासी'],
    'Thanjavur' => ['ta' => 'தஞ்சாவூர்', 'hi' => 'तंजावुर'],
    'Theni' => ['ta' => 'தேனி', 'hi' => 'तेनी'],
    'Thoothukudi' => ['ta' => 'தூத்துக்குடி', 'hi' => 'तूत्तुकुडि'],
    'Tiruchirappalli' => ['ta' => 'திருச்சிராப்பள்ளி', 'hi' => 'तिरुचिरापल्ली'],
    'Tirunelveli' => ['ta' => 'திருநெல்வேலி', 'hi' => 'तिरुनेलवेली'],
    'Tirupathur' => ['ta' => 'திருப்பத்தூர்', 'hi' => 'तिरुपत्तूर'],
    'Tiruppur' => ['ta' => 'திருப்பூர்', 'hi' => 'तिरुप्पुर'],
    'Tiruvallur' => ['ta' => 'திருவள்ளூர்', 'hi' => 'तिरुवल्लूर'],
    'Tiruvannamalai' => ['ta' => 'திருவண்ணாமலை', 'hi' => 'तिरुवन्नामलै'],
    'Tiruvarur' => ['ta' => 'திருவாரூர்', 'hi' => 'तिरुवारूर'],
    'Vellore' => ['ta' => 'வேலூர்', 'hi' => 'वेल्लोर'],
    'Viluppuram' => ['ta' => 'விழுப்புரம்', 'hi' => 'विलुप्पुरम'],
    'Virudhunagar' => ['ta' => 'விருதுநகர்', 'hi' => 'विरुधुनगर'],
];

function district_label($district) {
    $lang = function_exists('site_lang') ? site_lang() : 'en';
    return TN_DISTRICTS[$district][$lang] ?? $district;
}

function volunteer_role_label($role) {
    $lang = function_exists('site_lang') ? site_lang() : 'en';
    return VOLUNTEER_ROLES[$role][$lang] ?? $role;
}

// Order inside a district: by responsibility, then the order number, then name.
function volunteer_rank($role) {
    $i = array_search($role, array_keys(VOLUNTEER_ROLES), true);
    return $i === false ? count(VOLUNTEER_ROLES) : $i;
}

// Private details: Aadhaar, blood group and address are kept for the
// approvers only. They are never shown on the public volunteers page.
const VOLUNTEER_PRIVATE_COLUMNS = [
    'aadhaar' => "CHAR(12) NOT NULL DEFAULT '' AFTER active",
    'blood_group' => "VARCHAR(4) NOT NULL DEFAULT '' AFTER aadhaar",
    'address' => 'TEXT NULL AFTER blood_group',
];
const VOLUNTEER_BLOOD_GROUPS = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

// 12 digits, not starting with 0 or 1, with a valid Verhoeff check digit
// (the last digit), which catches most typing mistakes.
function aadhaar_valid($number) {
    if (!preg_match('/^[2-9][0-9]{11}$/', $number)) {
        return false;
    }
    static $d = [
        [0, 1, 2, 3, 4, 5, 6, 7, 8, 9], [1, 2, 3, 4, 0, 6, 7, 8, 9, 5], [2, 3, 4, 0, 1, 7, 8, 9, 5, 6],
        [3, 4, 0, 1, 2, 8, 9, 5, 6, 7], [4, 0, 1, 2, 3, 9, 5, 6, 7, 8], [5, 9, 8, 7, 6, 0, 4, 3, 2, 1],
        [6, 5, 9, 8, 7, 1, 0, 4, 3, 2], [7, 6, 5, 9, 8, 2, 1, 0, 4, 3], [8, 7, 6, 5, 9, 3, 2, 1, 0, 4],
        [9, 8, 7, 6, 5, 4, 3, 2, 1, 0],
    ];
    static $p = [
        [0, 1, 2, 3, 4, 5, 6, 7, 8, 9], [1, 5, 7, 6, 2, 8, 3, 0, 9, 4], [5, 8, 0, 3, 7, 9, 6, 1, 4, 2],
        [8, 9, 1, 6, 0, 4, 3, 5, 2, 7], [9, 4, 5, 3, 1, 2, 6, 8, 7, 0], [4, 2, 8, 6, 5, 7, 3, 9, 0, 1],
        [2, 7, 9, 3, 8, 0, 6, 4, 1, 5], [7, 0, 4, 6, 9, 1, 3, 2, 5, 8],
    ];
    $c = 0;
    foreach (array_reverse(str_split($number)) as $i => $digit) {
        $c = $d[$c][$p[$i % 8][(int) $digit]];
    }
    return $c === 0;
}

// "234567890124" -> "XXXX XXXX 0124", the only form the admin page shows.
function aadhaar_masked($number) {
    return $number === '' ? '' : 'XXXX XXXX ' . substr($number, -4);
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
        // Tables made before the private details were added get the new columns.
        $have = array_column($conn->query('SHOW COLUMNS FROM district_volunteers')->fetch_all(MYSQLI_ASSOC), 'Field');
        foreach (VOLUNTEER_PRIVATE_COLUMNS as $col => $def) {
            if (!in_array($col, $have, true)) {
                $conn->query("ALTER TABLE district_volunteers ADD COLUMN $col $def");
            }
        }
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

// A typed phone number in one form, "+91 97506 82449", or null if it is not a
// 10-digit Indian number. Accepts spaces, dashes, brackets, +91 and a leading 0;
// letters are refused.
function phone_normalize($phone) {
    $phone = trim((string) $phone);
    if (!preg_match('/^[0-9+\s().-]+$/', $phone)) {
        return null;
    }
    $d = preg_replace('/\D+/', '', $phone);
    if (strlen($d) === 12 && substr($d, 0, 2) === '91') {
        $d = substr($d, 2);
    } elseif (strlen($d) === 11 && $d[0] === '0') {
        $d = substr($d, 1);
    }
    if (!preg_match('/^[2-9][0-9]{9}$/', $d)) {
        return null;
    }
    return '+91 ' . substr($d, 0, 5) . ' ' . substr($d, 5);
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
