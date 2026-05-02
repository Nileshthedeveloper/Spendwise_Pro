<?php
/**
 * Lightweight .env loader + SMTP config helper.
 * Keeps secrets out of source files.
 */
function loadEnvFile($path)
{
    if (!file_exists($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0) {
            continue;
        }
        if (strpos($line, '=') === false) {
            continue;
        }

        list($key, $value) = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        $value = trim($value, "\"'");

        if ($key === '') {
            continue;
        }

        if (getenv($key) === false) {
            putenv("$key=$value");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
}

function envValue($key, $default = null)
{
    $value = getenv($key);
    if ($value !== false) {
        return $value;
    }
    if (isset($_ENV[$key])) {
        return $_ENV[$key];
    }
    if (isset($_SERVER[$key])) {
        return $_SERVER[$key];
    }
    return $default;
}

function getSmtpConfig()
{
    loadEnvFile(dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env');

    return [
        'host' => envValue('SMTP_HOST', ''),
        'port' => (int) envValue('SMTP_PORT', 587),
        'username' => envValue('SMTP_USERNAME', ''),
        'password' => envValue('SMTP_PASSWORD', ''),
        'encryption' => envValue('SMTP_ENCRYPTION', 'tls'),
        'from_email' => envValue('MAIL_FROM_EMAIL', ''),
        'from_name' => envValue('MAIL_FROM_NAME', 'SpendWise Pro'),
        'app_env' => envValue('APP_ENV', 'production'),
    ];
}
?>
