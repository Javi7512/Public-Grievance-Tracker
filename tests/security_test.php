<?php
require_once dirname(__DIR__) . '/security.php';

function check(bool $condition, string $description): void {
    if (!$condition) {
        fwrite(STDERR, "FAIL: " . $description . PHP_EOL);
        exit(1);
    }
    echo "PASS: " . $description . PHP_EOL;
}

startAppSession();
$checks = [];
$token = csrfToken();
$oldSession = session_id();
$checks[] = [strlen($token) === 64, 'CSRF token length'];
$checks[] = [validCsrfToken($token), 'valid CSRF token accepted'];
$checks[] = [!validCsrfToken(null), 'missing CSRF rejected'];
$checks[] = [!validCsrfToken('wrong'), 'incorrect CSRF rejected'];
$checks[] = [!validCsrfToken([]), 'non-string CSRF rejected'];
$checks[] = [!validPassword('too-short'), 'short password rejected'];
$checks[] = [validPassword('long unique example'), 'long password accepted'];
$checks[] = [!validPassword(str_repeat('x', 73)), 'oversized password rejected'];
$checks[] = [!validPassword("long-password\0"), 'null-byte password rejected'];
$checks[] = [textInput(['name' => []], 'name') === '', 'non-string input rejected'];
$checks[] = [e('<script>') === '&lt;script&gt;', 'output escaped'];
$checks[] = [validCategory('road') && !validCategory('anything'), 'category allowlist'];
$checks[] = [validStatus('resolved') && !validStatus('unknown'), 'status allowlist'];
$checks[] = [validDepartment('sanitation') && !validDepartment('unknown'), 'department allowlist'];
establishSession(['id' => 123, 'username' => 'test', 'name' => 'Test',
    'email' => 'test@example.invalid', 'role' => 'user']);
$checks[] = [session_id() !== $oldSession, 'session ID rotates after login'];
$checks[] = [$_SESSION['user_id'] === 123, 'session identity set'];
$checks[] = [!validCsrfToken($token), 'old CSRF token invalidated'];
session_destroy();
foreach ($checks as [$condition, $description]) {
    check($condition, $description);
}
