<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

include 'db_connection.php';

$stmt = $db->prepare("SELECT id, name FROM departments");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['error' => 'DB prepare failed']);
    exit;
}

if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode(['error' => 'DB execute failed']);
    $stmt->close();
    $db->close();
    exit;
}

$res = $stmt->get_result();

$out = [];
while ($row = $res->fetch_assoc()) {
    $out[] = [
        'id' => (string)$row['id'],
        'name' => $row['name'] ?? ''
    ];
}

$stmt->close();
$db->close();

http_response_code(200);
echo json_encode($out);
