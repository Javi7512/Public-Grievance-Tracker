<?php
require_once __DIR__ . '/config.php';

function getDbConnection(): mysqli {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn = new mysqli(
        envValue('PG_DB_HOST', '127.0.0.1'),
        envValue('PG_DB_USER'),
        envValue('PG_DB_PASSWORD'),
        envValue('PG_DB_NAME', 'grievance_tracker'),
        (int)envValue('PG_DB_PORT', '3306')
    );
    $conn->set_charset('utf8mb4');
    return $conn;
}
