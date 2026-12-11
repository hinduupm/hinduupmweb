<?php
// Daily message quotes and festival or special-day wishes that are emailed to
// the posters address. They are not activities: they go straight to X, with
// no approval, and never appear on the website. Approvers get an email with
// the link to each post, so a mistake can be deleted on x.com.
require_once __DIR__ . '/x_client.php';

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
function x_message_post(mysqli $conn, $id) {
    $stmt = $conn->prepare(
        "UPDATE x_messages SET x_status = 'posting', x_error = NULL
         WHERE id = ? AND (x_status IS NULL OR x_status = 'failed')"
    );
    $stmt->bind_param("i", $id);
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

        $post_id = x_post_with_image($conn, x_message_caption($message['caption']),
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

// Messages whose X post failed, newest first.
function x_messages_failed(mysqli $conn) {
    return $conn->query(
        "SELECT id, kind, caption, image_url, x_error FROM x_messages
         WHERE x_status = 'failed' ORDER BY id DESC LIMIT 20"
    )->fetch_all(MYSQLI_ASSOC);
}

function x_post_url($post_id) {
    return 'https://x.com/i/web/status/' . $post_id;
}

// The caption Claude read from the image, plus the hashtags, cut to fit X.
function x_message_caption($caption) {
    $cfg = hinduupm_config()['x'] ?? [];
    $caption = trim($caption);
    $tags = trim($cfg['hashtags'] ?? '');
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
