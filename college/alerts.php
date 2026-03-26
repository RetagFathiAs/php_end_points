<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

include 'db_connection.php';

$input = json_decode(file_get_contents('php://input'), true);
$title = $input['title'] ?? '';
$body = $input['body'] ?? '';
$student_id = $input['student_id'] ?? '';
$sender_id = $input['sender_id'] ?? '';
$sender_name = $input['sender_name'] ?? '';

if (empty($title) || empty($body) || empty($student_id) || empty($sender_id)) {
    http_response_code(400);
    echo json_encode(['error'=>'Missing required fields']);
    exit;
}

$stmt = $db->prepare("
  INSERT INTO alerts (title, body, student_id, sender_id, sender_name)
  VALUES (?, ?, ?, ?, ?)
");
$stmt->bind_param('sssss', $title, $body, $student_id, $sender_id, $sender_name);

if ($stmt->execute()) {
    $id = null;
    if (is_object($db) && isset($db->insert_id)) {
        $id = $db->insert_id;
    } elseif (function_exists('mysqli_insert_id')) {
        $id = @mysqli_insert_id($db);
    }
    echo json_encode(['success' => true, 'id' => $id]);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to insert alert']);
}

$stmt->close();
$db->close();
