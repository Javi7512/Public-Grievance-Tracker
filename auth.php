<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';

function registerUser($username, $name, $email, $password): array {
    if (!preg_match('/\A[A-Za-z0-9_.-]{3,50}\z/', $username) ||
        trim($name) === '' || strlen($name) > 100 ||
        strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        !validPassword($password)) {
        return ['success' => false, 'message' => 'Invalid registration details'];
    }
    $conn = getDbConnection();
    try {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (username, name, email, password, role) VALUES (?, ?, ?, ?, 'user')");
        $stmt->bind_param('ssss', $username, $name, $email, $hash);
        $stmt->execute();
        $id = $conn->insert_id;
        establishSession(['id' => $id, 'username' => $username, 'name' => $name,
            'email' => $email, 'role' => 'user']);
        return ['success' => true, 'user_id' => $id];
    } catch (mysqli_sql_exception $error) {
        if ($error->getCode() === 1062) {
            return ['success' => false, 'message' => 'Username or email is already in use'];
        }
        error_log('Registration failed: ' . $error->getCode());
        return ['success' => false, 'message' => 'Registration failed. Please try again later.'];
    } finally {
        $conn->close();
    }
}

function loginUser($username, $password): array {
    $failure = ['success' => false, 'message' => 'Invalid username or password'];
    if (strlen($username) > 50 || strlen($password) > 72 || str_contains($password, "\0")) {
        return $failure;
    }
    $conn = getDbConnection();
    try {
        // A database-backed bucket prevents bypass via deleting session cookies.
        $key = hash('sha256', strtolower($username) . '|' . ($_SERVER['REMOTE_ADDR'] ?? 'cli'));
        $window = intdiv(time(), 900);
        $stmt = $conn->prepare('INSERT INTO login_attempts (bucket, window_id, attempts) VALUES (?, ?, 1)
            ON DUPLICATE KEY UPDATE attempts = attempts + 1');
        $stmt->bind_param('si', $key, $window);
        $stmt->execute();
        $stmt = $conn->prepare('SELECT attempts FROM login_attempts WHERE bucket = ? AND window_id = ?');
        $stmt->bind_param('si', $key, $window);
        $stmt->execute();
        $attempts = (int)$stmt->get_result()->fetch_assoc()['attempts'];
        if ($attempts > 10) {
            return ['success' => false, 'message' => 'Too many login attempts. Try again later.'];
        }
        $oldWindow = $window - 4;
        $stmt = $conn->prepare('DELETE FROM login_attempts WHERE window_id < ?');
        $stmt->bind_param('i', $oldWindow);
        $stmt->execute();

        $stmt = $conn->prepare('SELECT id, username, name, email, password, role FROM users WHERE username = ?');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        // Perform a password verification even when no matching account exists.
        $hash = $user['password'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        if (!password_verify($password, $hash) || !$user) {
            return $failure;
        }
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
            $id = (int)$user['id'];
            $stmt->bind_param('si', $newHash, $id);
            $stmt->execute();
        }
        unset($user['password']);
        establishSession($user);
        return ['success' => true];
    } finally {
        $conn->close();
    }
}

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function isAdmin(): bool {
    $user = getCurrentUser();
    return $user !== null && $user['role'] === 'admin';
}

function logoutUser(): bool {
    $_SESSION = [];
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 3600, 'path' => $params['path'],
        'domain' => $params['domain'], 'secure' => $params['secure'],
        'httponly' => $params['httponly'], 'samesite' => 'Lax',
    ]);
    return session_destroy();
}

function getCurrentUser(): ?array {
    if (!isLoggedIn()) {
        return null;
    }
    $conn = getDbConnection();
    try {
        $stmt = $conn->prepare('SELECT id, username, name, email, role FROM users WHERE id = ?');
        $id = (int)$_SESSION['user_id'];
        $stmt->bind_param('i', $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: null;
    } finally {
        $conn->close();
    }
}

function requireUser(): array {
    $user = getCurrentUser();
    if (!$user) {
        if (isLoggedIn()) {
            logoutUser();
        }
        header('Location: login.php');
        exit;
    }
    return $user;
}
