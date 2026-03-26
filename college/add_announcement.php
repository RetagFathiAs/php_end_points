<?php
// add_announcement.php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

include 'db_connection.php'; // must set $db as mysqli connection

$input = json_decode(file_get_contents('php://input'), true) ?? [];

$title     = trim($input['title']   ?? '');
$body      = trim($input['body']    ?? '');
$publisher = trim($input['publisher'] ?? 'Unknown');

if ($title === '' || $body === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing required fields']);
    $db->close();
    exit;
}

$stmt = $db->prepare("INSERT INTO announcements (title, body, publisher) VALUES (?, ?, ?)");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Internal server error']);
    $db->close();
    exit;
}

$stmt->bind_param('sss', $title, $body, $publisher);

if ($stmt->execute()) {
    $id = $db->insert_id ?? null;
    echo json_encode(['success' => true, 'id' => (string)$id]);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to insert announcement']);
}

$stmt->close();
$db->close();
