<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

include 'db_connection.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Get messages by department + subject
    $departmentId = $_GET['department_id'] ?? '';
    $subjectId    = $_GET['subject_id'] ?? '';

    if (empty($departmentId) || empty($subjectId)) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing department_id or subject_id']);
        exit;
    }

$stmt = $db->prepare("
        SELECT id, department_id, subject_id, sender_id, sender_name, body, is_teacher, created_at
        FROM messages
        WHERE department_id = ? AND subject_id = ?
        ORDER BY created_at DESC
    ");
    $stmt->bind_param('ss', $departmentId, $subjectId);
    $stmt->execute();
    $result = $stmt->get_result();

    $messages = [];
    while ($row = $result->fetch_assoc()) {
        $messages[] = $row;
    }

    echo json_encode($messages);
    $stmt->close();

} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Insert new message
    $data = json_decode(file_get_contents('php://input'), true);

    $departmentId = $data['department_id'] ?? '';
    $subjectId    = $data['subject_id'] ?? '';
    $senderId     = $data['sender_id'] ?? '';
    $senderName   = $data['sender_name'] ?? '';
    $body         = $data['body'] ?? '';
    $isTeacher    = !empty($data['is_teacher']) ? 1 : 0;

    if (empty($departmentId) || empty($subjectId) || empty($body)) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing required fields']);
        exit;
    }

    $stmt = $db->prepare("
        INSERT INTO messages (department_id, subject_id, sender_id, sender_name, body, is_teacher)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param('sssssi', $departmentId, $subjectId, $senderId, $senderName, $body, $isTeacher);

    if ($stmt->execute()) {
        $newId = $db->insert_id; // get auto increment id
        echo json_encode(['success' => true, 'id' => $newId]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to insert message']);
    }

    $stmt->close();
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
}

$db->close();
