<?php
// Small WebP copies of activity posters for lists, so pages stay fast.
// A thumbnail for images/uploads/mail_abc.jpg is images/uploads/thumbs/mail_abc.webp.
// Nothing else depends on this file, so public pages can include it alone.

const POSTER_THUMB_WIDTH = 480;

// Path of the thumbnail relative to the site root, or null for remote images.
function poster_thumb_path($image_url) {
    if (!$image_url || preg_match('~^https?://~', $image_url)) {
        return null;
    }
    $name = pathinfo($image_url, PATHINFO_FILENAME);
    $dir = trim(dirname(ltrim($image_url, '/')), '.');
    return 'images/uploads/thumbs/' . ($dir && $dir !== 'images/uploads' ? md5($dir) . '_' : '') . $name . '.webp';
}

// Makes the thumbnail if it is missing. Returns its path relative to the site
// root, or null when it can't be made (then show the full poster instead).
function poster_thumb_make($image_url, $root = __DIR__) {
    $thumb = poster_thumb_path($image_url);
    if (!$thumb) {
        return null;
    }
    if (is_file("$root/$thumb")) {
        return $thumb;
    }
    $source = "$root/" . ltrim($image_url, '/');
    if (!is_file($source) || !function_exists('imagewebp')) {
        return null;
    }
    $data = @file_get_contents($source);
    $img = $data !== false ? @imagecreatefromstring($data) : false;
    if (!$img) {
        return null;
    }
    $w = imagesx($img);
    $h = imagesy($img);
    if ($w > POSTER_THUMB_WIDTH) {
        $small = imagescale($img, POSTER_THUMB_WIDTH, (int) round($h * POSTER_THUMB_WIDTH / $w), IMG_BICUBIC);
        imagedestroy($img);
        $img = $small;
    }
    if (!is_dir(dirname("$root/$thumb"))) {
        @mkdir(dirname("$root/$thumb"), 0755, true);
    }
    $ok = @imagewebp($img, "$root/$thumb", 72);
    imagedestroy($img);
    return $ok ? $thumb : null;
}
