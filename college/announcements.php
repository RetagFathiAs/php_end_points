<?php
// announcements.php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

include 'db_connection.php'; // must set $db as mysqli connection

// Simple: always return all announcements ordered by timestamp desc
$stmt = $db->prepare("
  SELECT id, title, body, publisher, `timestamp`
  FROM announcements
  ORDER BY `timestamp` DESC
");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Internal server error']);
    $db->close();
    exit;
}

if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Query failed']);
    $stmt->close();
    $db->close();
    exit;
}

$announcements = [];

// fetch results (works with mysqlnd or fallback)
if (method_exists($stmt, 'get_result')) {
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $announcements[] = [
            'id'        => isset($row['id']) ? (string)$row['id'] : '',
            'title'     => $row['title'] ?? '',
            'body'      => $row['body'] ?? '',
            'publisher' => $row['publisher'] ?? '',
            'timestamp' => $row['timestamp'] ?? '',
        ];
    }
} else {
    $stmt->bind_result($id, $title, $body, $publisher, $ts);
    while ($stmt->fetch()) {
        $announcements[] = [
            'id'        => isset($id) ? (string)$id : '',
            'title'     => $title ?? '',
            'body'      => $body ?? '',
            'publisher' => $publisher ?? '',
            'timestamp' => $ts ?? '',
        ];
    }
}

$stmt->close();
$db->close();

echo json_encode(['success' => true, 'announcements' => $announcements]);
