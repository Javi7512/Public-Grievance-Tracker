<?php
require_once dirname(__DIR__) . '/auth.php';
require_once dirname(__DIR__) . '/functions.php';
$user = requireUser();
$id = filter_var(textInput($_GET, 'id'), FILTER_VALIDATE_INT);
$grievance = $id && $id > 0 ? getGrievanceById($id, $user['id'], $user['role'] === 'admin') : null;
$path = $grievance ? evidenceFile($grievance['imagePath']) : null;
if (!$path) {
    http_response_code(404);
    exit('Evidence not found.');
}
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
if (!in_array($mime, ['image/jpeg', 'image/png', 'image/gif'], true)) {
    http_response_code(404);
    exit('Evidence not found.');
}
header('Content-Type: ' . $mime);
header('Content-Disposition: inline');
header('Content-Length: ' . filesize($path));
readfile($path);
