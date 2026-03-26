<?php
// Centralized database connection using mysqli
$dbHost = '127.0.0.1';
$dbUser = 'root';
$dbPass = '';
$dbName = 'college_system';

$db = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
if ($db->connect_errno) {
    error_log('DB connect error: ' . $db->connect_error);
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'DB connection failed']);
    exit;
}
$db->set_charset("utf8mb4");
?>
