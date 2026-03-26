<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

include 'db_connection.php';


$student_id = $_GET['student_id'] ?? '';
if (empty($student_id)) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing student_id']);
    exit;
}

// Return alerts for the given student ordered by newest first
$stmt = $db->prepare("
  SELECT id, title, body, student_id, sender_id, sender_name, created_at
  FROM alerts
  WHERE student_id = ?
  ORDER BY created_at DESC
");
$stmt->bind_param('s', $student_id);
$stmt->execute();
$res = $stmt->get_result();

$out = [];
while ($row = $res->fetch_assoc()) {
    $out[] = $row;
}

echo json_encode($out);
$stmt->close();
$db->close();
