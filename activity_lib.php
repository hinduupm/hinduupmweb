<?php
// Shared helpers for activities that arrive as emailed posters.
require_once __DIR__ . '/x_client.php';
require_once __DIR__ . '/poster_thumb.php';

function activity_types(mysqli $conn) {
    return $conn->query("SELECT id, type_name, description FROM activity_types ORDER BY id")->fetch_all(MYSQLI_ASSOC);
}

function activity_places(mysqli $conn) {
    return $conn->query("SELECT place_id, place_name FROM activity_place ORDER BY place_name")->fetch_all(MYSQLI_ASSOC);
}

function activity_get(mysqli $conn, $id) {
    $stmt = $conn->prepare(
        "SELECT a.*, t.type_name, p.place_name
         FROM spiritual_activities a
         LEFT JOIN activity_types t ON a.activity_type_id = t.id
         LEFT JOIN activity_place p ON p.place_id = a.activity_place_id
         WHERE a.id = ?"
    );
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row;
}

function activity_find_by_hash(mysqli $conn, $hash) {
    $stmt = $conn->prepare("SELECT id FROM spiritual_activities WHERE image_hash = ?");
    $stmt->bind_param("s", $hash);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ? (int) $row['id'] : null;
}

// $fields comes from the poster reader; ids of 0 mean "not matched".
function activity_create_pending(mysqli $conn, array $fields, $image_url, $image_hash, $submitted_by) {
    $type_id  = !empty($fields['activity_type_id']) ? (int) $fields['activity_type_id'] : null;
    $place_id = !empty($fields['place_id']) ? (int) $fields['place_id'] : null;
    $date     = !empty($fields['activity_date']) ? $fields['activity_date'] : null;
    $new_place = $place_id ? null : (trim($fields['new_place_name'] ?? '') ?: null);

    $stmt = $conn->prepare(
        "INSERT INTO spiritual_activities
         (activity_type_id, activity_place_id, location, description, image_url, activity_date, created_at,
          status, source, title, district, new_place_name, image_hash, submitted_by, reader_notes)
         VALUES (?, ?, ?, ?, ?, ?, NOW(), 'pending', 'email', ?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param(
        "iissssssssss",
        $type_id, $place_id, $fields['location'], $fields['description'], $image_url, $date,
        $fields['title'], $fields['district'], $new_place, $image_hash, $submitted_by, $fields['notes']
    );
    $stmt->execute();
    $id = $stmt->insert_id;
    $stmt->close();
    return $id;
}

// Returns null on success, or a short reason why the activity can't be published yet.
function activity_publish(mysqli $conn, $id, $reviewer) {
    $activity = activity_get($conn, $id);
    if (!$activity || $activity['status'] !== 'pending') {
        return 'already handled';
    }
    if (empty($activity['activity_type_id'])) {
        return 'activity type is missing';
    }
    if (empty($activity['activity_date'])) {
        return 'date is missing';
    }

    $place_id = $activity['activity_place_id'];
    if (empty($place_id)) {
        if (empty($activity['new_place_name'])) {
            return 'district is missing';
        }
        $place_id = activity_place_id_for($conn, $activity['new_place_name']);
    }

    $stmt = $conn->prepare(
        "UPDATE spiritual_activities
         SET status = 'published', activity_place_id = ?, new_place_name = NULL, reviewed_by = ?, reviewed_at = NOW()
         WHERE id = ? AND status = 'pending'"
    );
    $stmt->bind_param("isi", $place_id, $reviewer, $id);
    $stmt->execute();
    $stmt->close();
    poster_thumb_make($activity['image_url']);   // small copy for the public lists
    return null;
}

function activity_reject(mysqli $conn, $id, $reviewer) {
    $stmt = $conn->prepare(
        "UPDATE spiritual_activities SET status = 'rejected', reviewed_by = ?, reviewed_at = NOW()
         WHERE id = ? AND status = 'pending'"
    );
    $stmt->bind_param("si", $reviewer, $id);
    $stmt->execute();
    $changed = $stmt->affected_rows > 0;
    $stmt->close();
    return $changed;
}

// Finds a place by name, adding it when it is new.
function activity_place_id_for(mysqli $conn, $name) {
    $stmt = $conn->prepare("SELECT place_id FROM activity_place WHERE place_name = ?");
    $stmt->bind_param("s", $name);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($row) {
        return (int) $row['place_id'];
    }

    $stmt = $conn->prepare("INSERT INTO activity_place (place_name) VALUES (?)");
    $stmt->bind_param("s", $name);
    $stmt->execute();
    $id = $stmt->insert_id;
    $stmt->close();
    return $id;
}

// Short summary used in the review emails.
function activity_summary(array $activity) {
    $place = $activity['place_name'] ?: (($activity['new_place_name'] ?? '') ? $activity['new_place_name'] . ' (புதியது)' : '?');
    $lines = [
        $activity['title'] ?: ($activity['type_name'] ?: 'செயல்பாடு'),
        'வகை: ' . ($activity['type_name'] ?: '?'),
        'மாவட்டம்: ' . ($activity['district'] ?: '?') . ' → ' . $place,
        'இடம்: ' . ($activity['location'] ?: '?'),
        'நாள்: ' . ($activity['activity_date'] ? date('d-m-Y', strtotime($activity['activity_date'])) : '?'),
    ];
    if (!empty($activity['reader_notes'])) {
        $lines[] = 'குறிப்பு: ' . $activity['reader_notes'];
    }
    return implode("\n", $lines);
}

// Posts a published activity's poster to X once. Never throws: returns null
// when posted (or posting is off), otherwise a short reason, which is also
// saved in x_error so the admin page can offer a retry.
function activity_post_to_x(mysqli $conn, $id) {
    if (!x_enabled()) {
        return null;
    }
    // Claim the row first so two clicks or two approvers can't post it twice.
    $stmt = $conn->prepare(
        "UPDATE spiritual_activities SET x_status = 'posting', x_error = NULL
         WHERE id = ? AND status = 'published' AND (x_status IS NULL OR x_status = 'failed')"
    );
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $claimed = $stmt->affected_rows === 1;
    $stmt->close();
    if (!$claimed) {
        return null;  // already posted, being posted, or not published
    }

    try {
        $activity = activity_get($conn, $id);
        $post_id = x_post_with_image($conn, activity_x_caption($activity), __DIR__ . '/' . ltrim($activity['image_url'], '/'));
        $stmt = $conn->prepare(
            "UPDATE spiritual_activities SET x_status = 'posted', x_post_id = ?, x_posted_at = NOW() WHERE id = ?"
        );
        $stmt->bind_param("si", $post_id, $id);
        $stmt->execute();
        $stmt->close();
        return null;
    } catch (Throwable $e) {
        $reason = $e->getMessage();
        error_log('hinduupm X post for activity ' . $id . ': ' . $reason);
        $stmt = $conn->prepare("UPDATE spiritual_activities SET x_status = 'failed', x_error = ? WHERE id = ?");
        $stmt->bind_param("si", $reason, $id);
        $stmt->execute();
        $stmt->close();
        return $reason;
    }
}

// Published activities whose X post failed, newest first.
function activity_x_failed(mysqli $conn) {
    return $conn->query(
        "SELECT id, title, activity_date, x_error FROM spiritual_activities
         WHERE status = 'published' AND x_status = 'failed' ORDER BY reviewed_at DESC LIMIT 20"
    )->fetch_all(MYSQLI_ASSOC);
}

// Tamil caption for X: title, place, date, description and hashtags, cut to
// fit 280 characters. A link is added only when the config asks for one,
// because X charges about 13 times more for a post that contains a link.
function activity_x_caption(array $activity) {
    $cfg = hinduupm_config()['x'] ?? [];
    $place = trim(implode(', ', array_filter([$activity['location'] ?? '', $activity['place_name'] ?? ''])));

    $head = [trim($activity['title'] ?: ($activity['type_name'] ?: 'இந்து ஒருங்கிணைப்பு மேம்பாட்டு இயக்கம்'))];
    if ($place !== '') {
        $head[] = '📍 ' . $place;
    }
    if (!empty($activity['activity_date'])) {
        $head[] = '📅 ' . date('d-m-Y', strtotime($activity['activity_date']));
    }
    $tail = [];
    if (!empty($cfg['hashtags'])) {
        $tail[] = trim($cfg['hashtags']);
    }
    if (!empty($cfg['include_link'])) {
        $tail[] = hinduupm_config()['site_url'];
    }

    $description = trim(preg_replace('/\s+/u', ' ', $activity['description'] ?? ''));
    $build = function ($desc) use ($head, $tail) {
        return implode("\n\n", array_filter([implode("\n", $head), $desc, implode("\n", $tail)], 'strlen'));
    };

    $text = $build($description);
    while (x_text_length($text) > 280 && $description !== '') {
        $description = mb_substr($description, 0, max(0, mb_strlen($description) - 10));
        $description = $description === '' ? '' : rtrim($description) . '…';
        $text = $build($description);
        if (mb_strlen($description) <= 1) {
            $description = '';
            $text = $build('');
        }
    }
    // Still too long without a description: cut the whole thing.
    while (x_text_length($text) > 280) {
        $text = mb_substr($text, 0, mb_strlen($text) - 5);
    }
    return $text;
}
?>
