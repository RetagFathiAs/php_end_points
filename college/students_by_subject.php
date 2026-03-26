<?php
// students_by_subject.php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

include 'db_connection.php';

// Accept course_id (required) and optional department_id
$course_id = $_GET['course_id'] ?? '';
$department_id = $_GET['department_id'] ?? '';

if (empty($course_id)) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing course_id']);
    $db->close();
    exit;
}

/*
  Return students who are enrolled in any active course_offering for the given course_id.
  - Only consider course_offerings whose semester is active (semesters.active = 1).
  - Optionally filter by department (section -> department_id).
  - Return enrollment_id (useful as recipient key), student_id, and student_name.
*/

if (!empty($department_id)) {
    $sql = "
      SELECT
        e.id AS enrollment_id,
        s.id AS student_id,
        COALESCE(s.full_name) AS student_name
      FROM enrollments e
      JOIN students s ON e.student_id = s.id
      JOIN course_offerings co ON e.course_offering_id = co.id
      JOIN sections se ON co.section_id = se.id
      JOIN semesters sem ON co.semester_id = sem.id
      WHERE co.course_id = ?
        AND sem.active = 1
        AND se.department_id = ?
      ORDER BY s.full_name
    ";
    $stmt = $db->prepare($sql);
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['error' => 'DB prepare failed']);
        $db->close();
        exit;
    }
    $stmt->bind_param('ii', $course_id, $department_id);
} else {
    $sql = "
SELECT
  e.id AS enrollment_id,
  s.id AS student_id,
  COALESCE(s.full_name) AS student_name
FROM enrollments e
JOIN students s ON e.student_id = s.id
JOIN course_offerings co ON e.course_offering_id = co.id
JOIN semesters sem ON co.semester_id = sem.id
WHERE co.course_id = ?
  AND sem.active = 1
  AND e.status = 'in_progress'
ORDER BY s.full_name;


    ";
    $stmt = $db->prepare($sql);
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['error' => 'DB prepare failed']);
        $db->close();
        exit;
    }
    $stmt->bind_param('i', $course_id);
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
while ($r = $res->fetch_assoc()) {
    $out[] = [
        'student_id'    => isset($r['student_id']) ? (string)$r['student_id'] : '',
        'student_name'  => $r['student_name'] ?? '',
    ];
}

$stmt->close();
$db->close();

http_response_code(200);
echo json_encode($out);
