<?php
include __DIR__ . '/../backend/db.php';

$error = '';
$success = '';
$valid_token = false;
$token = '';

function agent_log_reset($hypothesisId, $location, $message, $data = [])
{
    $payload = [
        'sessionId' => 'a69e78',
        'runId' => 'investigation',
        'hypothesisId' => $hypothesisId,
        'location' => $location,
        'message' => $message,
        'data' => $data,
        'timestamp' => round(microtime(true) * 1000),
    ];
    @file_put_contents(dirname(__DIR__) . '/debug-a69e78.log', json_encode($payload) . PHP_EOL, FILE_APPEND);
}

try {
    $tokenCol = $conn->query("SHOW COLUMNS FROM users LIKE 'reset_token'");
    if ($tokenCol && $tokenCol->num_rows === 0) {
        $conn->query("ALTER TABLE users ADD COLUMN reset_token VARCHAR(255) DEFAULT NULL");
    }
} catch (Throwable $e) {
    throw $e;
}

try {
    $expiryCol = $conn->query("SHOW COLUMNS FROM users LIKE 'reset_token_expiry'");
    if ($expiryCol && $expiryCol->num_rows === 0) {
        $conn->query("ALTER TABLE users ADD COLUMN reset_token_expiry DATETIME DEFAULT NULL");
    }
} catch (Throwable $e) {
    throw $e;
}

if (isset($_GET['token'])) {
    $token = trim($_GET['token']);
} elseif (isset($_POST['token'])) {
    $token = trim($_POST['token']);
}
// #region agent log
agent_log_reset('H6', 'reset_password.php:44', 'Reset page token intake', ['token_present' => $token !== '', 'token_length' => strlen($token)]);
// #endregion

if ($token === '') {
    header('Location: login.php');
    exit;
}

$token_escaped = $conn->real_escape_string($token);
$tokenOnlyResult = $conn->query("SELECT id, reset_token_expiry, NOW() AS db_now, TIMESTAMPDIFF(SECOND, NOW(), reset_token_expiry) AS seconds_left FROM users WHERE reset_token='$token_escaped' LIMIT 1");
if ($tokenOnlyResult && $tokenOnlyResult->num_rows > 0) {
    $tokenRow = $tokenOnlyResult->fetch_assoc();
    // #region agent log
    agent_log_reset('H8', 'reset_password.php:53', 'Token exists before expiry check', [
        'rows' => (int)$tokenOnlyResult->num_rows,
        'seconds_left' => isset($tokenRow['seconds_left']) ? (int)$tokenRow['seconds_left'] : null,
        'db_now' => $tokenRow['db_now'] ?? null,
        'token_expiry' => $tokenRow['reset_token_expiry'] ?? null
    ]);
    // #endregion
} else {
    // #region agent log
    agent_log_reset('H8', 'reset_password.php:62', 'Token missing before expiry check', ['rows' => $tokenOnlyResult ? 0 : -1]);
    // #endregion
}
$result = $conn->query("SELECT id FROM users WHERE reset_token='$token_escaped' AND reset_token_expiry > NOW() LIMIT 1");
// #region agent log
agent_log_reset('H7', 'reset_password.php:52', 'Reset token validation query result', ['rows' => $result ? (int)$result->num_rows : -1]);
// #endregion

if ($result && $result->num_rows > 0) {
    $valid_token = true;
    $user = $result->fetch_assoc();
} else {
    $error = 'This reset link is invalid or expired. Request a new one.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid_token) {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm_password) {
        $error = 'Password and confirm password do not match.';
    } else {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password=?, reset_token=NULL, reset_token_expiry=NULL WHERE id=?");
        $stmt->bind_param("si", $hashed, $user['id']);

        if ($stmt->execute()) {
            $success = 'Password has been reset successfully. You can login now.';
            $valid_token = false;
        } else {
            $error = 'Unable to reset password right now. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | SpendWise Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page d-flex align-items-center justify-content-center">
    <div class="auth-card glass-card animate-slide-up">
        <h2 class="text-center mb-2 text-gradient">Reset Password</h2>
        <p class="text-center text-muted mb-4">Create a new password for your account</p>

        <?php if ($error): ?>
            <div class="alert alert-danger p-2 text-center small"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success p-2 text-center small"><?= htmlspecialchars($success) ?></div>
            <a href="login.php" class="btn btn-neon w-100 mt-2">Go to login</a>
        <?php endif; ?>

        <?php if ($valid_token && !$success): ?>
        <form method="POST">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
            <div class="mb-3">
                <label class="form-label text-muted small">New Password</label>
                <input type="password" name="password" class="form-control glass-input" minlength="6" required>
            </div>
            <div class="mb-4">
                <label class="form-label text-muted small">Confirm New Password</label>
                <input type="password" name="confirm_password" class="form-control glass-input" minlength="6" required>
            </div>
            <button type="submit" class="btn btn-neon w-100">Reset Password</button>
        </form>
        <?php endif; ?>

        <p class="text-center mt-4 mb-0">
            <a href="forgot_password.php" class="text-info text-decoration-none">Request a new reset link</a>
        </p>
    </div>
</body>
</html>

