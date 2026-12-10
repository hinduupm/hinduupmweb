<?php
// Posts to the organisation's X (Twitter) account through the X API v2.
// X turned off OAuth 1.0a for new apps, so this uses OAuth 2.0: an approver
// connects @hinduupm once at connect_x.php, and the refresh token kept in the
// x_auth table renews the 2-hour access token. Uses curl directly because the
// cPanel deploy only copies top-level PHP files.
require_once __DIR__ . '/config_loader.php';

const X_API = 'https://api.x.com';
const X_AUTHORIZE_URL = 'https://x.com/i/oauth2/authorize';
const X_SCOPES = 'tweet.read tweet.write users.read media.write offline.access';
const X_MAX_IMAGE_BYTES = 4900000; // X accepts images up to 5 MB

// True when posting to X is switched on and the app keys are filled in.
function x_enabled() {
    $cfg = hinduupm_config()['x'] ?? [];
    return !empty($cfg['enabled']) && !empty($cfg['client_id']) && !empty($cfg['client_secret']);
}

function x_api_base() {
    return hinduupm_config()['x']['base_url'] ?? X_API;
}

// The address X sends the approver back to after they allow access.
function x_redirect_uri() {
    return rtrim(hinduupm_config()['site_url'], '/') . '/connect_x.php';
}

// Posts $text with the image at $image_path. Returns the new post's id.
function x_post_with_image(mysqli $conn, $text, $image_path) {
    $token = x_access_token($conn);
    $media_id = x_upload_image($token, $image_path);
    $response = x_request($token, '/2/tweets', [
        'json' => ['text' => $text, 'media' => ['media_ids' => [$media_id]]],
    ]);
    if (empty($response['data']['id'])) {
        throw new RuntimeException('X did not return a post id');
    }
    return $response['data']['id'];
}

function x_upload_image($token, $image_path) {
    $upload = x_shrink_image($image_path);
    try {
        $response = x_request($token, '/2/media/upload', [
            'multipart' => [
                'media'          => new CURLFile($upload),
                'media_category' => 'tweet_image',
            ],
        ]);
    } finally {
        if ($upload !== $image_path) {
            @unlink($upload);
        }
    }
    if (empty($response['data']['id'])) {
        throw new RuntimeException('X did not return a media id');
    }
    return $response['data']['id'];
}

// Returns a JPEG copy under X's size limit, or the original if it already fits.
function x_shrink_image($path) {
    if (!is_readable($path)) {
        throw new RuntimeException('poster image not found: ' . basename($path));
    }
    if (filesize($path) <= X_MAX_IMAGE_BYTES) {
        return $path;
    }
    if (!function_exists('imagecreatefromstring')) {
        throw new RuntimeException('poster is over 5 MB and GD is not available to shrink it');
    }
    $img = imagecreatefromstring(file_get_contents($path));
    $base = tempnam(sys_get_temp_dir(), 'xposter');
    @unlink($base);
    $out = $base . '.jpg';
    foreach ([2400, 2000, 1600, 1200] as $edge) {
        $scale = min(1, $edge / max(imagesx($img), imagesy($img)));
        $small = imagescale($img, (int) (imagesx($img) * $scale), (int) (imagesy($img) * $scale));
        imagejpeg($small, $out, 85);
        clearstatcache(true, $out);
        if (filesize($out) <= X_MAX_IMAGE_BYTES) {
            return $out;
        }
    }
    @unlink($out);
    throw new RuntimeException('poster is too large for X even after shrinking');
}

// Login link for connect_x.php. Keeps the PKCE verifier and state in the session.
function x_authorize_url() {
    $_SESSION['x_state'] = bin2hex(random_bytes(16));
    $_SESSION['x_verifier'] = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
    $challenge = rtrim(strtr(base64_encode(hash('sha256', $_SESSION['x_verifier'], true)), '+/', '-_'), '=');
    return X_AUTHORIZE_URL . '?' . http_build_query([
        'response_type'         => 'code',
        'client_id'             => hinduupm_config()['x']['client_id'],
        'redirect_uri'          => x_redirect_uri(),
        'scope'                 => X_SCOPES,
        'state'                 => $_SESSION['x_state'],
        'code_challenge'        => $challenge,
        'code_challenge_method' => 'S256',
    ], '', '&', PHP_QUERY_RFC3986);
}

// Handles X's redirect back to connect_x.php. Returns the connected @username.
function x_finish_connect(mysqli $conn, $code, $state) {
    $expected = $_SESSION['x_state'] ?? '';
    $verifier = $_SESSION['x_verifier'] ?? '';
    unset($_SESSION['x_state'], $_SESSION['x_verifier']);
    if ($expected === '' || !hash_equals($expected, (string) $state)) {
        throw new RuntimeException('the sign-in link expired, please press Connect again');
    }
    $tokens = x_token_request([
        'grant_type'    => 'authorization_code',
        'code'          => $code,
        'redirect_uri'  => x_redirect_uri(),
        'code_verifier' => $verifier,
    ]);
    $me = x_request($tokens['access_token'], '/2/users/me', ['get' => true]);
    $username = $me['data']['username'] ?? '';
    x_save_tokens($conn, $tokens, $username);
    return $username;
}

// The connected account, or null.
function x_connection(mysqli $conn) {
    $row = $conn->query("SELECT username, updated_at FROM x_auth WHERE id = 1")->fetch_assoc();
    return $row ?: null;
}

// A valid access token, refreshed when it is about to expire. The row lock
// stops two requests from refreshing at once: X replaces the refresh token
// on every refresh, so a second refresh with the old one would fail.
function x_access_token(mysqli $conn) {
    $conn->begin_transaction();
    try {
        $row = $conn->query("SELECT * FROM x_auth WHERE id = 1 FOR UPDATE")->fetch_assoc();
        if (!$row || empty($row['refresh_token'])) {
            throw new RuntimeException('X account is not connected; an admin must open connect_x.php');
        }
        if (strtotime($row['expires_at']) > time() + 120) {
            $conn->commit();
            return $row['access_token'];
        }
        $tokens = x_token_request([
            'grant_type'    => 'refresh_token',
            'refresh_token' => $row['refresh_token'],
        ]);
        x_save_tokens($conn, $tokens, $row['username']);
        $conn->commit();
        return $tokens['access_token'];
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}

function x_save_tokens(mysqli $conn, array $tokens, $username) {
    $expires = date('Y-m-d H:i:s', time() + (int) ($tokens['expires_in'] ?? 7200));
    $refresh = $tokens['refresh_token'] ?? '';
    if ($refresh === '') {
        throw new RuntimeException('X did not return a refresh token');
    }
    $stmt = $conn->prepare(
        "INSERT INTO x_auth (id, username, access_token, refresh_token, expires_at, updated_at)
         VALUES (1, ?, ?, ?, ?, NOW())
         ON DUPLICATE KEY UPDATE username = VALUES(username), access_token = VALUES(access_token),
             refresh_token = VALUES(refresh_token), expires_at = VALUES(expires_at), updated_at = NOW()"
    );
    $stmt->bind_param("ssss", $username, $tokens['access_token'], $refresh, $expires);
    $stmt->execute();
    $stmt->close();
}

// Calls the token endpoint as a confidential client (Basic auth with the app's keys).
function x_token_request(array $fields) {
    $cfg = hinduupm_config()['x'];
    $ch = curl_init(x_api_base() . '/2/oauth2/token');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/x-www-form-urlencoded',
            'Authorization: Basic ' . base64_encode($cfg['client_id'] . ':' . $cfg['client_secret']),
        ],
        CURLOPT_POSTFIELDS     => http_build_query($fields),
    ]);
    return x_finish_curl($ch, '/2/oauth2/token');
}

// $body is ['json' => array], ['multipart' => array] or ['get' => true].
function x_request($token, $path, array $body) {
    $headers = ['Authorization: Bearer ' . $token];
    $ch = curl_init(x_api_base() . $path);
    $opts = [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60];
    if (isset($body['json'])) {
        $headers[] = 'Content-Type: application/json';
        $opts[CURLOPT_POST] = true;
        $opts[CURLOPT_POSTFIELDS] = json_encode($body['json'], JSON_UNESCAPED_UNICODE);
    } elseif (isset($body['multipart'])) {
        $opts[CURLOPT_POST] = true;
        $opts[CURLOPT_POSTFIELDS] = $body['multipart'];  // curl sets the multipart Content-Type
    }
    $opts[CURLOPT_HTTPHEADER] = $headers;
    curl_setopt_array($ch, $opts);
    return x_finish_curl($ch, $path);
}

function x_finish_curl($ch, $path) {
    $raw    = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error  = curl_error($ch);
    curl_close($ch);

    if ($raw === false) {
        throw new RuntimeException('X request failed: ' . $error);
    }
    $response = json_decode($raw, true);
    if ($status < 200 || $status >= 300) {
        $detail = $response['detail'] ?? $response['error_description'] ?? $response['title']
            ?? ($response['errors'][0]['message'] ?? $raw);
        throw new RuntimeException('X returned ' . $status . ' for ' . $path . ': ' . mb_substr((string) $detail, 0, 300));
    }
    return $response;
}

// Length as X counts it: most scripts (Latin, Tamil, Hindi) count 1 per
// character, CJK and emoji count 2, and every link counts 23.
function x_text_length($text) {
    $text = preg_replace('~https?://\S+~u', str_repeat('x', 23), $text);
    $len = 0;
    foreach (preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY) as $ch) {
        $cp = mb_ord($ch, 'UTF-8');
        $light = $cp <= 4351 || ($cp >= 8192 && $cp <= 8205) || ($cp >= 8208 && $cp <= 8223)
            || ($cp >= 8242 && $cp <= 8247);
        $len += $light ? 1 : 2;
    }
    return $len;
}
?>
