<?php
// Admin page that connects the organisation's X account (@hinduupm) once,
// so published posters can be posted there. X sends the approver back here
// after they press "Authorize app".
session_start();
header('Content-Type: text/html; charset=utf-8');
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    $_SESSION['after_login'] = $_SERVER['REQUEST_URI'];
    header("Location: login.php");
    exit;
}
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

include 'db_connection.php';
require_once __DIR__ . '/x_client.php';

$message = '';
$error = '';
if (!x_enabled()) {
    $error = "Posting to X is switched off. Fill in the 'x' section of hinduupm_config.php and set 'enabled' => true.";
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Invalid form, please reload the page.');
    }
    header('Location: ' . x_authorize_url());
    exit;
} elseif (isset($_GET['error'])) {
    $error = 'X did not connect: ' . $_GET['error'] . '.';
} elseif (isset($_GET['code'])) {
    try {
        $username = x_finish_connect($conn, $_GET['code'], $_GET['state'] ?? '');
        $message = 'Connected to @' . $username . '. Published posters will now be posted there.';
    } catch (Throwable $e) {
        error_log('hinduupm X connect: ' . $e->getMessage());
        $error = 'Could not connect: ' . $e->getMessage();
    }
}

$connection = x_enabled() ? x_connection($conn) : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connect X</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-dark" style="background: linear-gradient(315deg,#bdd4e7,#8693ab);">
        <span class="navbar-brand mb-0 h1 ms-3">Hindu UPM — Admin</span>
        <div class="ms-auto me-3">
            <a href="pendingActivities.php" class="btn btn-light btn-sm me-2">Pending posters</a>
            <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
        </div>
    </nav>
    <div class="container mt-4" style="max-width: 640px;">
        <h1 class="mb-4">Post published posters to X</h1>
        <?php if ($message): ?>
            <div class="alert alert-success"><?= htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (x_enabled()): ?>
            <p>
                <?php if ($connection): ?>
                    Connected to <strong>@<?= htmlspecialchars($connection['username']); ?></strong>
                    (last renewed <?= htmlspecialchars($connection['updated_at']); ?>).
                <?php else: ?>
                    No X account is connected yet.
                <?php endif; ?>
            </p>
            <p class="text-muted small">
                Before you press the button, sign in to x.com as <strong>@hinduupm</strong> in this browser,
                so X asks that account for permission and not your personal one.
            </p>
            <form method="POST">
                <input type="hidden" name="csrf" value="<?= $_SESSION['csrf']; ?>">
                <button type="submit" class="btn btn-dark"><?= $connection ? 'Connect again' : 'Connect X account'; ?></button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
