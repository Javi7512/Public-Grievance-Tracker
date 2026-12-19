<?php
require_once __DIR__ . '/config.php';

function e($value): string {
    return htmlspecialchars(is_scalar($value) ? (string)$value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function textInput(array $input, string $key, string $default = ''): string {
    return is_string($input[$key] ?? null) ? $input[$key] : $default;
}

function csrfToken(): string {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validCsrfToken($token): bool {
    return is_string($token) && isset($_SESSION['csrf_token']) &&
        hash_equals($_SESSION['csrf_token'], $token);
}

function requireCsrf(): void {
    if (!validCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Invalid or expired form token. Reload the page and try again.');
    }
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function establishSession(array $user): void {
    $_SESSION = [];
    if (!session_regenerate_id(true)) {
        throw new RuntimeException('Unable to establish session');
    }
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['name'] = $user['name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['last_activity'] = time();
    $_SESSION['authenticated_at'] = time();
    csrfToken();
}

function validPassword(string $password): bool {
    // Bcrypt truncates at 72 bytes; reject rather than silently truncate.
    return strlen($password) >= 12 && strlen($password) <= 72 &&
        !str_contains($password, "\0");
}

function validCategory(string $category): bool {
    return in_array($category, ['road', 'water', 'garbage', 'transport', 'other'], true);
}

function validStatus(string $status): bool {
    return in_array($status, ['pending', 'in-progress', 'resolved'], true);
}

function validDepartment(string $department): bool {
    return in_array($department, ['public-works', 'water-authority', 'sanitation',
        'transport-authority', 'municipal-office', 'other'], true);
}
