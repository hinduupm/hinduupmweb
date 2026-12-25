<?php
// Shared setup for the new site: language choice, translated text and the
// page layout. Every page in /new starts with: require __DIR__ . '/inc/boot.php';

const SITE_LANGS = ['ta', 'en', 'hi'];

// The district volunteers pages (volunteers.php and volunteers-admin.php) are
// hidden for now: no menu or footer link, and both pages send visitors home.
// Set to true to bring them back.
const SHOW_VOLUNTEERS = false;

// Sends the visitor to the home page when the volunteers pages are hidden.
function volunteers_hidden_exit() {
    if (!SHOW_VOLUNTEERS) {
        header('Location: ./', true, 302);
        exit;
    }
}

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
    return "teaching.php?n=$n";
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
    if (!SHOW_VOLUNTEERS) {
        unset($nav['volunteers']);
    }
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
<link rel="stylesheet" href="assets/css/site.css?v=13">
</head>
<body class="lang-<?= $lang ?>">
<a class="skip" href="#main"><?= e(t('nav.skip')) ?></a>
<header class="site-header">
  <div class="bar">
    <img class="deity" src="assets/img/header-left.webp" width="262" height="164" alt="<?= e(t('alt.lingam')) ?>">
    <a class="brand" href="./">
      <img src="assets/img/logo.webp" width="256" height="240" alt="Hindu UPM">
      <span class="names"><b lang="ta">இந்து ஒருங்கிணைப்பு மேம்பாட்டு இயக்கம்</b><b lang="en">Hindu United Progressive Movement</b></span>
    </a>
    <img class="deity" src="assets/img/header-right.webp" width="244" height="164" alt="<?= e(t('alt.krishna')) ?>">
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
  <div class="foot-top"><div class="wrap cols">
    <div>
      <h2><?= e(t('footer.office')) ?></h2>
      <p><?= e(t('contact.office_new')) ?></p>
      <p><a href="tel:+919750682449">+91 97506 82449</a> · <a href="mailto:hinduupm@gmail.com">hinduupm@gmail.com</a></p>
    </div>
    <div>
      <h2><?= e(t('footer.links')) ?></h2>
      <p><a href="seva.php"><?= e(t('nav.seva')) ?></a><br><a href="books.php"><?= e(t('nav.books')) ?></a><br><?php if (SHOW_VOLUNTEERS): ?><a href="volunteers.php"><?= e(t('nav.volunteers')) ?></a><br><?php endif; ?><a href="videos.php"><?= e(t('nav.videos')) ?></a></p>
    </div>
    <div>
      <h2><?= e(t('footer.follow')) ?></h2>
      <a class="wa-btn" href="https://whatsapp.com/channel/0029Va4k6B8Fi8xikDBG632C" rel="noopener"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg><?= e(t('footer.whatsapp')) ?></a>
      <ul class="social">
        <li><a href="https://www.facebook.com/hinduupm/" rel="noopener"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>Facebook</a></li>
        <li><a href="https://www.youtube.com/@hinduupm" rel="noopener"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>YouTube</a></li>
        <li><a href="https://x.com/hinduupm" rel="noopener"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18.901 1.153h3.68l-8.04 9.19L24 22.846h-7.406l-5.8-7.584-6.638 7.584H.474l8.6-9.83L0 1.154h7.594l5.243 6.932ZM17.61 20.644h2.039L6.486 3.24H4.298Z"/></svg>X (Twitter)</a></li>
      </ul>
    </div>
    <div>
      <h2><?= e(t('footer.donate')) ?></h2>
      <p>UPI: 9750682449@upi<br><a href="contact.php#donate"><?= e(t('footer.donate_more')) ?></a></p>
    </div>
  </div></div>
  <div class="foot-bottom"><p class="wrap copy">© <?= date('Y') ?> Hindu United Progressive Movement · Regd 185/4-2012</p></div>
</footer>
<script src="assets/js/site.js?v=3" defer></script>
</body>
</html>
<?php
}
