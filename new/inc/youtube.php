<?php
// Latest videos from the organisation's YouTube channels, read from each
// channel's public RSS feed on the server and cached for a few hours, so the
// page needs no API key and loads no YouTube code until someone presses play.

const YT_CHANNELS = [
    'gvn' => ['name' => 'GodIsVeryNear', 'handle' => 'godisverynear', 'id' => ''],
    'dt' => ['name' => 'DheiveegaThendral', 'handle' => '', 'id' => 'UCnB_TsbRvtXbI6mPFtuRlsw'],
    // Videos of our activities; 'img' is the picture shown if the feed can't be read.
    'upm' => ['name' => 'Hindu UPM', 'handle' => 'hinduupm', 'id' => 'UCLUejiIDvr9qm4oX1DuLoUQ', 'img' => 'anna'],
];
const YT_CACHE_DIR = 'images/uploads/cache';
const YT_CACHE_SECONDS = 6 * 3600;

// Channels in the order to show them: Dheiveega Thendral (Tamil) first for
// Tamil readers, GodIsVeryNear first for everyone else, then the activities channel.
function yt_channels_for_lang($lang) {
    $order = $lang === 'ta' ? ['dt', 'gvn', 'upm'] : ['gvn', 'dt', 'upm'];
    $out = [];
    foreach ($order as $key) {
        $out[$key] = YT_CHANNELS[$key];
    }
    return $out + YT_CHANNELS;
}

function yt_channel_url(array $c) {
    return $c['handle'] ? 'https://www.youtube.com/@' . $c['handle'] : 'https://www.youtube.com/channel/' . $c['id'];
}

function yt_fetch($url) {
    $ctx = stream_context_create(['http' => ['timeout' => 6, 'header' => "User-Agent: Mozilla/5.0 (compatible; hinduupm.org)\r\nAccept-Language: en\r\n"]]);
    $body = @file_get_contents($url, false, $ctx);
    return $body === false ? null : $body;
}

// Channel ID for a handle such as "godisverynear", read from the channel page.
function yt_resolve_id($handle) {
    $html = yt_fetch('https://www.youtube.com/@' . rawurlencode($handle));
    // The page also names featured channels, so read the channel's own ID
    // (externalId or the canonical link) before any other channelId.
    foreach (['~"externalId"\s*:\s*"(UC[\w-]{22})"~', '~rel="canonical" href="https://www\.youtube\.com/channel/(UC[\w-]{22})"~'] as $re) {
        if ($html && preg_match($re, $html, $m)) {
            return $m[1];
        }
    }
    return null;
}

// Parses a channel feed into [['id','title','published'], ...].
function yt_parse_feed($xml) {
    $prev = libxml_use_internal_errors(true);
    $feed = simplexml_load_string($xml);
    libxml_use_internal_errors($prev);
    if (!$feed) {
        return null;
    }
    $out = [];
    foreach ($feed->entry as $entry) {
        $yt = $entry->children('http://www.youtube.com/xml/schemas/2015');
        $id = (string) $yt->videoId;
        if (preg_match('/^[\w-]{11}$/', $id)) {
            $out[] = ['id' => $id, 'title' => (string) $entry->title, 'published' => substr((string) $entry->published, 0, 10)];
        }
    }
    return $out;
}

// Latest videos of one channel. Uses the cache, refreshes it when old, and
// falls back to the old copy if YouTube can't be reached.
function yt_latest($key, $limit = 9) {
    $c = YT_CHANNELS[$key];
    $dir = dirname(__DIR__, 2) . '/' . YT_CACHE_DIR;
    $file = "$dir/youtube-$key.json";
    $cached = is_readable($file) ? json_decode((string) file_get_contents($file), true) : null;
    if (!$cached || time() - ($cached['at'] ?? 0) > YT_CACHE_SECONDS) {
        $id = $c['id'] ?: ($cached['channel'] ?? null) ?: yt_resolve_id($c['handle']);
        $videos = $id ? yt_parse_feed((string) yt_fetch('https://www.youtube.com/feeds/videos.xml?channel_id=' . $id)) : null;
        if ($videos) {
            $cached = ['at' => time(), 'channel' => $id, 'videos' => $videos];
        } elseif ($cached) {
            $cached['at'] = time() - YT_CACHE_SECONDS + 1800; // try again in 30 minutes
        } else {
            $cached = ['at' => time() - YT_CACHE_SECONDS + 1800, 'channel' => $id, 'videos' => []];
        }
        if (is_dir($dir) || @mkdir($dir, 0755, true)) {
            @file_put_contents($file, json_encode($cached, JSON_UNESCAPED_UNICODE), LOCK_EX);
        }
    }
    return array_slice($cached['videos'] ?? [], 0, $limit);
}

// A video tile that shows only the thumbnail until pressed (see site.js).
function yt_tile(array $v) {
    $id = e($v['id']);
    return '<figure class="yt"><a class="yt-play" href="https://www.youtube.com/watch?v=' . $id . '" data-yt="' . $id . '">'
        . '<img src="https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg" alt="" loading="lazy" width="480" height="360">'
        . '<span class="yt-btn" aria-hidden="true">▶</span></a>'
        . '<figcaption>' . e($v['title']) . '</figcaption></figure>';
}
