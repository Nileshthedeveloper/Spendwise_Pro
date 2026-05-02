<?php
include __DIR__ . '/../backend/db.php';
include __DIR__ . '/../backend/mail_config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$error = '';
$success = '';
$show_verify_form = false;
$pending_email = '';

function agent_log($hypothesisId, $location, $message, $data = [])
{
    $payload = [
        'sessionId' => 'a69e78',
        'runId' => 'code-verification',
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

function sendResetCodeEmail($to_email, $code)
{
    $cfg = getSmtpConfig();
    $isConfigPresent = $cfg['host'] !== '' && $cfg['username'] !== '' && $cfg['password'] !== '' && $cfg['from_email'] !== '';
    // #region agent log
    agent_log('H4', 'forgot_password.php:59', 'SMTP config readiness', [
        'configured' => $isConfigPresent,
        'port' => (int)$cfg['port'],
        'encryption' => (string)$cfg['encryption']
    ]);
    // #endregion
    if (!$isConfigPresent) {
        return false;
    }

    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $cfg['host'];
        $mail->SMTPAuth = true;
        $mail->Username = $cfg['username'];
        $mail->Password = $cfg['password'];
        $mail->Port = (int)$cfg['port'];
        if ($cfg['encryption'] === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } else {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        }
        $mail->setFrom($cfg['from_email'], $cfg['from_name']);
        $mail->addAddress($to_email);
        $mail->Subject = 'SpendWise Pro Password Reset Code';
        $mail->Body = "Your SpendWise Pro password reset code is: $code\n\nThis code will expire in 10 minutes.\nIf you did not request this, ignore this email.";
        $mail->send();
        return true;
    } catch (Exception $e) {
        // #region agent log
        agent_log('H5', 'forgot_password.php:91', 'SMTP send failed', ['error' => $e->getMessage()]);
        // #endregion
        return false;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'request_code';
    if ($action === 'request_code') {
        // #region agent log
        agent_log('H1', 'forgot_password.php:109', 'Request reset code action received');
        // #endregion
        $email = trim($_POST['email'] ?? '');
        $pending_email = $email;

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            $stmt = $conn->prepare("SELECT id, email FROM users WHERE email=? LIMIT 1");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result && $result->num_rows > 0) {
                $user = $result->fetch_assoc();
                $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);

                $update = $conn->prepare("UPDATE users SET reset_token=?, reset_token_expiry=DATE_ADD(NOW(), INTERVAL 10 MINUTE) WHERE id=?");
                $update->bind_param("si", $code, $user['id']);
                $tokenStored = $update->execute();
                // #region agent log
                agent_log('H2', 'forgot_password.php:130', 'Code store result', [
                    'stored' => (bool)$tokenStored,
                    'affected_rows' => $update->affected_rows,
                    'user_id' => (int)$user['id']
                ]);
                // #endregion

                $emailSent = sendResetCodeEmail($user['email'], $code);
                // #region agent log
                agent_log('H3', 'forgot_password.php:139', 'Reset code email send result', ['sent' => (bool)$emailSent]);
                // #endregion

                if ($emailSent) {
                    $success = 'Verification code sent. Enter it below to reset your password.';
                    $show_verify_form = true;
                    $pending_email = $user['email'];
                } else {
                    $error = 'Unable to send verification code right now. Please check SMTP settings and try again.';
                }
            } else {
                $success = 'If this email exists, a verification code has been sent.';
            }
        }
    } elseif ($action === 'verify_code') {
        // #region agent log
        agent_log('H6', 'forgot_password.php:154', 'Verify code action received');
        // #endregion
        $email = trim($_POST['verify_email'] ?? '');
        $code = trim($_POST['verification_code'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $pending_email = $email;
        $show_verify_form = true;

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^\d{6}$/', $code)) {
            $error = 'Please enter a valid email and 6-digit verification code.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters.';
        } elseif ($password !== $confirm_password) {
            $error = 'Password and confirm password do not match.';
        } else {
            $verify = $conn->prepare("SELECT id FROM users WHERE email=? AND reset_token=? AND reset_token_expiry > NOW() LIMIT 1");
            $verify->bind_param("ss", $email, $code);
            $verify->execute();
            $valid = $verify->get_result();
            // #region agent log
            agent_log('H7', 'forgot_password.php:173', 'Verification code validation result', ['rows' => $valid ? (int)$valid->num_rows : -1]);
            // #endregion
            if ($valid && $valid->num_rows > 0) {
                $user = $valid->fetch_assoc();
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $reset = $conn->prepare("UPDATE users SET password=?, reset_token=NULL, reset_token_expiry=NULL WHERE id=?");
                $reset->bind_param("si", $hashed, $user['id']);
                $resetOk = $reset->execute();
                // #region agent log
                agent_log('H8', 'forgot_password.php:181', 'Password reset update result', ['updated' => (bool)$resetOk, 'user_id' => (int)$user['id']]);
                // #endregion
                if ($resetOk) {
                    $success = 'Password has been reset successfully. You can login now.';
                    $show_verify_form = false;
                    $pending_email = '';
                } else {
                    $error = 'Unable to reset password right now. Please try again.';
                }
            } else {
                $error = 'Verification code is invalid or expired.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | SpendWise Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page d-flex align-items-center justify-content-center">
    <div class="auth-card glass-card animate-slide-up">
        <h2 class="text-center mb-2 text-gradient">Forgot Password</h2>
        <p class="text-center text-muted mb-4">Enter your email to receive a verification code</p>

        <?php if ($error): ?>
            <div class="alert alert-danger p-2 text-center small"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success p-2 text-center small"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="action" value="request_code">
            <div class="mb-3">
                <label class="form-label text-muted small">Email Address</label>
                <input type="email" name="email" class="form-control glass-input" placeholder="Enter your registered email" required>
            </div>
            <button type="submit" class="btn btn-neon w-100">
                <i class="fas fa-paper-plane me-1"></i> Send Verification Code
            </button>
        </form>

        <?php if ($show_verify_form): ?>
            <form method="POST" class="mt-3">
                <input type="hidden" name="action" value="verify_code">
                <div class="mb-3">
                    <label class="form-label text-muted small">Email Address</label>
                    <input type="email" name="verify_email" class="form-control glass-input" value="<?= htmlspecialchars($pending_email) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label text-muted small">Verification Code</label>
                    <input type="text" name="verification_code" class="form-control glass-input" placeholder="Enter 6-digit code" pattern="\d{6}" maxlength="6" required>
                </div>
                <div class="mb-3">
                    <label class="form-label text-muted small">New Password</label>
                    <input type="password" name="password" class="form-control glass-input" minlength="6" required>
                </div>
                <div class="mb-3">
                    <label class="form-label text-muted small">Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control glass-input" minlength="6" required>
                </div>
                <button type="submit" class="btn btn-neon w-100">Verify Code & Reset Password</button>
            </form>
        <?php endif; ?>

        <p class="text-center mt-4 mb-0">
            <a href="login.php" class="text-info text-decoration-none">Back to login</a>
        </p>
    </div>
</body>
</html>

