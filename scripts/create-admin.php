<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once dirname(__DIR__) . '/db.php';
require_once dirname(__DIR__) . '/security.php';

$username = $argv[1] ?? '';
$email = $argv[2] ?? '';
$name = $argv[3] ?? 'Administrator';
$password = rtrim((string)fgets(STDIN), "\r\n");
if (!preg_match('/\A[A-Za-z0-9_.-]{3,50}\z/', $username) ||
    strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    strlen($name) > 100 || !validPassword($password)) {
    fwrite(STDERR, "Usage: php scripts/create-admin.php USER EMAIL [NAME]; supply a unique 12-72 byte password on stdin.\n");
    exit(1);
}
$conn = getDbConnection();
try {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (username, name, email, password, role) VALUES (?, ?, ?, ?, 'admin')");
    $stmt->bind_param('ssss', $username, $name, $email, $hash);
    $stmt->execute();
    echo "Administrator created.\n";
} catch (mysqli_sql_exception $error) {
    fwrite(STDERR, "Could not create administrator. Check database and unique username/email.\n");
    exit(1);
} finally {
    $conn->close();
}
