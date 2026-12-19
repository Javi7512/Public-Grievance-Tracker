<?php
declare(strict_types=1);

define('SITE_TITLE', 'Public Grievance Tracker');
define('UPLOAD_DIR', getenv('PG_UPLOAD_DIR') ?: __DIR__ . '/storage/uploads');
define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024);

function envValue(string $name, ?string $default = null): string {
    $value = getenv($name);
    if ($value !== false && $value !== '') {
        return $value;
    }
    if ($default !== null) {
        return $default;
    }
    throw new RuntimeException("Required environment variable missing: " . $name);
}

if (PHP_SAPI !== 'cli') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header('Cache-Control: no-store');
}

function startAppSession(): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    // Local HTTP is permitted only when explicitly configured.
    $secure = getenv('PG_ALLOW_HTTP') !== '1';
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    session_name('pg_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
    if (isset($_SESSION['user_id']) &&
        (time() - (int)($_SESSION['last_activity'] ?? 0) > 1800 ||
         time() - (int)($_SESSION['authenticated_at'] ?? 0) > 28800)) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    if (isset($_SESSION['user_id'])) {
        $_SESSION['last_activity'] = time();
    }
}

if (PHP_SAPI !== 'cli') {
    startAppSession();
}
