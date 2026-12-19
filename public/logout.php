<?php
require_once dirname(__DIR__) . '/auth.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Use the sign-out form.');
}
requireCsrf();
logoutUser();
header('Location: login.php', true, 303);
exit;
