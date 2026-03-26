<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

include 'db_connection.php';

$semester = isset($_GET['semester']) ? (int)$_GET['semester'] : 0;
$department_id = isset($_GET['department_id']) && $_GET['department_id'] !== '' ? (int)$_GET['department_id'] : null;

if ($semester <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing semester']);
    exit;
}

if (!is_null($department_id)) {
    $sql = "SELECT DISTINCT s.id AS student_id, s.full_name AS student_name
FROM students s
JOIN enrollments e ON e.student_id = s.id
JOIN course_offerings co ON co.id = e.course_offering_id
JOIN semesters sem ON sem.id = co.semester_id
JOIN sections se ON se.id = co.section_id
WHERE co.status = 'active'
  AND sem.active = 1
  AND sem.semester_number = ?
  AND se.department_id = ?";
    $stmt = $db->prepare($sql);
    if ($stmt === false) {
        http_response_code(500);
        echo json_encode(['error' => 'Prepare failed', 'details' => $db->error]);
        exit;
    }
    $stmt->bind_param('ii', $semester, $department_id);
} else {
    $sql = "SELECT DISTINCT s.id AS student_id, s.full_name AS student_name
FROM students s
JOIN enrollments e ON e.student_id = s.id
JOIN course_offerings co ON co.id = e.course_offering_id
JOIN semesters sem ON sem.id = co.semester_id
WHERE co.status = 'active'
  AND sem.active = 1
  AND sem.semester_number = ?";
    $stmt = $db->prepare($sql);
    if ($stmt === false) {
        http_response_code(500);
        echo json_encode(['error' => 'Prepare failed', 'details' => $db->error]);
        exit;
    }
    $stmt->bind_param('i', $semester);
}

$stmt->execute();
$res = $stmt->get_result();
$out = [];
while ($r = $res->fetch_assoc()) $out[] = $r;
echo json_encode($out);
$stmt->close();
$db->close();
