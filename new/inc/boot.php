<?php
// Shared setup for the new site: language choice, translated text and the
// page layout. Every page in /new starts with: require __DIR__ . '/inc/boot.php';

const SITE_LANGS = ['ta', 'en', 'hi'];

// Language: ?lang= wins and is remembered in a cookie for a year. A first-time
// visitor gets Tamil, unless their browser asks for Hindi, or for English
// without any Indian locale (a visitor from outside India).
function site_lang() {
    static $lang = null;
    if ($lang !== null) {
        return $lang;
    }
    $asked = $_GET['lang'] ?? null;
    if (in_array($asked, SITE_LANGS, true)) {
        $lang = $asked;
        if (!headers_sent()) {
            setcookie('lang', $lang, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']);
        }
        return $lang;
    }
    $saved = $_COOKIE['lang'] ?? null;
    if (in_array($saved, SITE_LANGS, true)) {
        return $lang = $saved;
    }
    return $lang = site_lang_from_browser($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '');
}

function site_lang_from_browser($header) {
    $header = strtolower(trim($header));
    $primary = substr($header, 0, 2);
    if ($primary === 'hi') {
        return 'hi';
    }
    if ($primary === 'en' && strpos($header, '-in') === false) {
        return 'en';   // English browser with no Indian locale: likely abroad
    }
    return 'ta';
}

// Text for the current language: t('nav.home'). Falls back to English, then
// to the key itself, so a missing translation never breaks a page.
function t($key) {
    static $strings = [];
    $lang = site_lang();
    foreach ([$lang, 'en'] as $l) {
        if (!isset($strings[$l])) {
            $strings[$l] = require __DIR__ . "/../lang/$l.php";
        }
        if (array_key_exists($key, $strings[$l])) {
            return $strings[$l][$key];
        }
    }
    return $key;
}

function e($text) {
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

// Link to the same page in another language.
function lang_url($lang) {
    $query = $_GET;
    $query['lang'] = $lang;
    return strtok($_SERVER['REQUEST_URI'] ?? '', '?') . '?' . http_build_query($query);
}

// The old pages that hold the full text of each teaching, per language.
function teaching_url($n) {
    $suffix = ['ta' => '', 'en' => '_eng', 'hi' => '_hi'][site_lang()];
    return "/method_{$n}{$suffix}.html";
}

// Database connection for public pages. Returns null instead of stopping the
// page, so the site still shows when the database is down.
function site_db() {
    static $conn = false;
    if ($conn !== false) {
        return $conn;
    }
    $conn = null;
    $root = dirname(__DIR__, 2);
    // hinduupm_config() stops the page when no config exists, so check first.
    $configs = array_filter([getenv('HINDUUPM_CONFIG') ?: null, dirname($root) . '/hinduupm_config.php', $root . '/config.local.php'], 'is_readable');
    if (!$configs) {
        return $conn;
    }
    try {
        require_once $root . '/config_loader.php';
        $db = hinduupm_config()['db'];
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $conn = new mysqli($db['host'], $db['username'], $db['password'], $db['name'], (int) $db['port']);
        $conn->set_charset('utf8mb4');
    } catch (Throwable $e) {
        error_log('hinduupm new site: database unavailable: ' . $e->getMessage());
        $conn = null;
    }
    return $conn;
}

function page_start($title, $active, $description = '', $image = '') {
    $lang = site_lang();
    $full = $title ? $title . ' · ' . t('site.name') : t('site.name') . ' · ' . t('site.tagline');
    $nav = [
        'home' => './', 'about' => 'about.php', 'seva' => 'seva.php',
        'activities' => 'activities.php', 'events' => 'events.php', 'videos' => 'videos.php',
        'books' => 'books.php', 'volunteers' => 'volunteers.php', 'contact' => 'contact.php',
    ];
    ?><!doctype html>
<html lang="<?= $lang ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($full) ?></title>
<meta name="description" content="<?= e($description ?: t('site.description')) ?>">
<meta property="og:title" content="<?= e($full) ?>">
<meta property="og:description" content="<?= e($description ?: t('site.description')) ?>">
<meta property="og:image" content="<?= e($image ?: 'https://hinduupm.org/new/assets/img/hero.webp') ?>">
<meta name="theme-color" content="#162b75">
<link rel="icon" href="assets/img/favicon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Sans:wght@400;600;700&family=Noto+Sans+Tamil:wght@400;600;700&family=Noto+Serif+Tamil:wght@600;700&family=Noto+Sans+Devanagari:wght@400;600;700&display=swap">
<link rel="stylesheet" href="assets/css/site.css?v=7">
</head>
<body class="lang-<?= $lang ?>">
<a class="skip" href="#main"><?= e(t('nav.skip')) ?></a>
<header class="site-header">
  <div class="wrap bar">
    <img class="deity" src="assets/img/lingam.webp" width="360" height="280" alt="<?= e(t('alt.lingam')) ?>">
    <a class="brand" href="./">
      <img src="assets/img/logo.webp" width="256" height="240" alt="Hindu UPM">
      <span class="names"><b lang="ta">இந்து ஒருங்கிணைப்பு மேம்பாட்டு இயக்கம்</b><b lang="en">Hindu United Progressive Movement</b></span>
    </a>
    <img class="deity" src="assets/img/krishna.webp" width="109" height="164" alt="<?= e(t('alt.krishna')) ?>">
  </div>
  <div class="menu-row">
    <div class="wrap menu-bar">
      <button class="menu-btn" aria-expanded="false" aria-controls="menu" aria-label="<?= e(t('nav.menu')) ?>">☰ <?= e(t('nav.menu')) ?></button>
      <nav id="menu" class="menu" aria-label="Main">
        <?php foreach ($nav as $key => $href): ?>
          <a class="nav-<?= $key ?>" href="<?= e($href) ?>" <?= $key === $active ? 'aria-current="page"' : '' ?>><?= e(t("nav.$key")) ?></a>
        <?php endforeach; ?>
      </nav>
      <nav class="langs" aria-label="Language">
        <a href="<?= e(lang_url('ta')) ?>" lang="ta" <?= $lang === 'ta' ? 'aria-current="true"' : '' ?>>தமிழ்</a>
        <a href="<?= e(lang_url('en')) ?>" lang="en" <?= $lang === 'en' ? 'aria-current="true"' : '' ?>>English</a>
        <a href="<?= e(lang_url('hi')) ?>" lang="hi" <?= $lang === 'hi' ? 'aria-current="true"' : '' ?>>हिन्दी</a>
      </nav>
    </div>
  </div>
</header>
<main id="main">
<?php
}

function page_end() {
    ?>
</main>
<footer class="site-footer">
  <div class="wrap cols">
    <div>
      <h2><?= e(t('footer.office')) ?></h2>
      <p><?= e(t('contact.office_new')) ?></p>
      <p><a href="tel:+919750682449">+91 97506 82449</a> · <a href="mailto:hinduupm@gmail.com">hinduupm@gmail.com</a></p>
    </div>
    <div>
      <h2><?= e(t('footer.links')) ?></h2>
      <p><a href="seva.php"><?= e(t('nav.seva')) ?></a><br><a href="books.php"><?= e(t('nav.books')) ?></a><br><a href="volunteers.php"><?= e(t('nav.volunteers')) ?></a><br><a href="videos.php">YouTube</a> · <a href="https://x.com/hinduupm">X</a></p>
    </div>
    <div>
      <h2><?= e(t('footer.donate')) ?></h2>
      <p>UPI: 9750682449@upi<br><a href="contact.php#donate"><?= e(t('footer.donate_more')) ?></a></p>
    </div>
  </div>
  <p class="wrap copy">© <?= date('Y') ?> Hindu United Progressive Movement · Regd 185/4-2012</p>
</footer>
<script src="assets/js/site.js?v=3" defer></script>
</body>
</html>
<?php
}
