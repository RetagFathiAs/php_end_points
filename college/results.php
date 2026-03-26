<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Accept, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

include 'db_connection.php'; // must set $db as mysqli connection

// Accept id from GET or POST JSON
$studentId = '';
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $studentId = isset($_GET['id']) ? trim($_GET['id']) : '';
} else {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $studentId = isset($input['id']) ? trim($input['id']) : '';
}

if ($studentId === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing id']);
    exit;
}

/*
  For each enrollment (student -> enrollment -> course_offering -> semester active),
  select course info and the latest grade.total for that enrollment (if any).
  The subquery picks the most recent grade by updated_at (fallback to id if updated_at null).
*/
$sql = "
SELECT
  c.id AS course_id,
  c.name AS course_name,
  (
    SELECT CAST(g2.total AS CHAR)
    FROM grades g2
    WHERE g2.enrollment_id = e.id
    ORDER BY
      COALESCE(g2.updated_at, '1970-01-01 00:00:00') DESC,
      g2.id DESC
    LIMIT 1
  ) AS total_grade
FROM enrollments e
JOIN course_offerings co ON e.course_offering_id = co.id
JOIN semesters sem ON co.semester_id = sem.id
JOIN courses c ON co.course_id = c.id
WHERE e.student_id = ?
  AND sem.active = 1
ORDER BY c.name ASC
";

$stmt = $db->prepare($sql);
if (!$stmt) {
    error_log('DB prepare failed: ' . $db->error);
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Internal server error']);
    $db->close();
    exit;
}

$bindType = 's';
if (!$stmt->bind_param($bindType, $studentId)) {
    error_log('Bind param failed: ' . $stmt->error);
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Internal server error']);
    $stmt->close();
    $db->close();
    exit;
}

if (!$stmt->execute()) {
    error_log('Execute failed: ' . $stmt->error);
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Internal server error']);
    $stmt->close();
    $db->close();
    exit;
}

$rows = [];
if (method_exists($stmt, 'get_result')) {
    $result = $stmt->get_result();
    while ($r = $result->fetch_assoc()) {
        $rows[] = [
            'course_id'   => isset($r['course_id']) ? (string)$r['course_id'] : '',
            'course_name' => $r['course_name'] ?? '',
            // return empty string when no grade exists
            'total_grade' => $r['total_grade'] === null ? '0.0' : (string)$r['total_grade'],
        ];
    }
} else {
    // Fallback: bind_result
    $stmt->bind_result($course_id, $course_name, $total_grade);
    while ($stmt->fetch()) {
        $rows[] = [
            'course_id'   => isset($course_id) ? (string)$course_id : '',
            'course_name' => $course_name ?? '',
            'total_grade' => $total_grade === null ? '' : (string)$total_grade,
        ];
    }
}

$stmt->close();
$db->close();

http_response_code(200);
echo json_encode(['success' => true, 'id' => $studentId, 'grades' => $rows]);
