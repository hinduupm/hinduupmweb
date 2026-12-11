<?php
// Daily message quotes and festival or special-day wishes that are emailed to
// the posters address. They are not activities and never appear on the
// website: an approver checks or edits the caption on pendingActivities.php
// and presses Post to X.
require_once __DIR__ . '/x_client.php';
require_once __DIR__ . '/tamil_date.php';

function x_message_find_by_hash(mysqli $conn, $hash) {
    $stmt = $conn->prepare("SELECT id FROM x_messages WHERE image_hash = ?");
    $stmt->bind_param("s", $hash);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ? (int) $row['id'] : null;
}

function x_message_create(mysqli $conn, $kind, $caption, $image_url, $image_hash, $submitted_by) {
    $stmt = $conn->prepare(
        "INSERT INTO x_messages (kind, caption, image_url, image_hash, submitted_by, created_at)
         VALUES (?, ?, ?, ?, ?, NOW())"
    );
    $stmt->bind_param("sssss", $kind, $caption, $image_url, $image_hash, $submitted_by);
    $stmt->execute();
    $id = $stmt->insert_id;
    $stmt->close();
    return $id;
}

// Posts a message to X once. Never throws: returns null when posted,
// otherwise the reason, which is also saved so the admin page can retry.
function x_message_post(mysqli $conn, $id, $reviewer) {
    $stmt = $conn->prepare(
        "UPDATE x_messages SET x_status = 'posting', x_error = NULL, reviewed_by = ?
         WHERE id = ? AND (x_status IS NULL OR x_status = 'failed')"
    );
    $stmt->bind_param("si", $reviewer, $id);
    $stmt->execute();
    $claimed = $stmt->affected_rows === 1;
    $stmt->close();
    if (!$claimed) {
        return null;  // already posted or being posted
    }

    try {
        $stmt = $conn->prepare("SELECT * FROM x_messages WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $message = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $post_id = x_post_with_image($conn, x_message_caption($message['caption'], $message['kind']),
            __DIR__ . '/' . ltrim($message['image_url'], '/'));
        $stmt = $conn->prepare("UPDATE x_messages SET x_status = 'posted', x_post_id = ?, x_posted_at = NOW() WHERE id = ?");
        $stmt->bind_param("si", $post_id, $id);
        $stmt->execute();
        $stmt->close();
        return null;
    } catch (Throwable $e) {
        $reason = $e->getMessage();
        error_log('hinduupm X post for message ' . $id . ': ' . $reason);
        $stmt = $conn->prepare("UPDATE x_messages SET x_status = 'failed', x_error = ? WHERE id = ?");
        $stmt->bind_param("si", $reason, $id);
        $stmt->execute();
        $stmt->close();
        return $reason;
    }
}

function x_message_get(mysqli $conn, $id) {
    $stmt = $conn->prepare("SELECT * FROM x_messages WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row;
}

// Messages waiting for approval, or whose X post failed, oldest first.
function x_messages_waiting(mysqli $conn) {
    return $conn->query(
        "SELECT * FROM x_messages WHERE x_status IS NULL OR x_status = 'failed' ORDER BY id"
    )->fetch_all(MYSQLI_ASSOC);
}

// Saves an approver's edit to the caption, while the message is not yet posted.
function x_message_set_caption(mysqli $conn, $id, $caption) {
    $stmt = $conn->prepare(
        "UPDATE x_messages SET caption = ? WHERE id = ? AND (x_status IS NULL OR x_status = 'failed')"
    );
    $stmt->bind_param("si", $caption, $id);
    $stmt->execute();
    $stmt->close();
}

function x_message_reject(mysqli $conn, $id, $reviewer) {
    $stmt = $conn->prepare(
        "UPDATE x_messages SET x_status = 'rejected', reviewed_by = ?
         WHERE id = ? AND (x_status IS NULL OR x_status = 'failed')"
    );
    $stmt->bind_param("si", $reviewer, $id);
    $stmt->execute();
    $stmt->close();
}

function x_post_url($post_id) {
    return 'https://x.com/i/web/status/' . $post_id;
}

// Caption for a daily quote: the hashtag, then the header line Claude read
// from the image (Tamil date, weekday, special day, date), e.g.
// "#TempleDivineMessage\n25 கார்த்திகை வெள்ளிக்கிழமை | 11.12.2026".
// Without a header, today's calculated Tamil date and date are used.
function x_quote_caption($header = '') {
    $tag = trim(hinduupm_config()['x']['quote_hashtags'] ?? '#TempleDivineMessage');
    $header = trim($header);
    if ($header === '') {
        $ymd = (new DateTime('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d');
        list($month, $day) = explode(' ', tamil_date($ymd));
        $header = $day . ' ' . $month . ' | ' . date('d.m.Y', strtotime($ymd));
    }
    return $tag . "\n" . $header;
}

// The text posted to X. Wishes get the hashtags added; a quote's caption
// already has its own. Cut to fit X's 280 characters.
function x_message_caption($caption, $kind) {
    $cfg = hinduupm_config()['x'] ?? [];
    $caption = trim($caption);
    $tags = $kind === 'quote' ? '' : trim($cfg['hashtags'] ?? '');
    $build = function ($c) use ($tags) {
        return implode("\n\n", array_filter([$c, $tags], 'strlen'));
    };
    $text = $build($caption);
    while (x_text_length($text) > 280 && mb_strlen($caption) > 1) {
        $caption = rtrim(mb_substr($caption, 0, max(1, mb_strlen($caption) - 10))) . '…';
        $text = $build($caption);
    }
    return $text;
}
?>
