<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

include 'db_connection.php';

$student_id    = isset($_GET['id']) ? trim($_GET['id']) : '';
$isTeacher = isset($_GET['teacher']) ? intval($_GET['teacher']) : 0;

if ($student_id === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing id']);
    exit;
}

if ($isTeacher === 1) {
    // Query teachers + subjects, include teacher_name
    $stmt = $db->prepare('SELECT DISTINCT
  c.id    AS course_id,
  c.name  AS course_name,
  d.id    AS DepartmentID,
  d.name  AS department_name,
  t.full_name as name
FROM teachers t
JOIN teaching_assignments ti ON ti.teacher_id = t.id
JOIN course_offerings co ON ti.course_offering_id = co.id
JOIN courses c ON co.course_id = c.id
JOIN sections se ON se.id = co.section_id
JOIN departments d ON d.id = se.department_id
WHERE t.id = ?;

    ');
} else {
    // Query students + subjects, include student_name
    $stmt = $db->prepare("
        SELECT DISTINCT
  c.id             AS course_id,
  c.name           AS course_name,
  d.name           AS department_name,
  d.id           AS DepartmentID,
  s.full_name     AS name
FROM enrollments e
JOIN course_offerings co ON e.course_offering_id = co.id
JOIN courses c ON co.course_id = c.id
JOIN students s ON s.id = e.student_id
JOIN sections se ON se.id = s.section_id
JOIN departments d ON d.id = se.department_id
WHERE e.student_id = ?
  AND e.status = 'in_progress';
");
}

$stmt->bind_param('s', $student_id);
$stmt->execute();
$result = $stmt->get_result();

$subjects = [];
$name = '';
$teacherFlag = $isTeacher;

while ($row = $result->fetch_assoc()) {
    $subjects[] = [
        'course_name'  => $row['course_name'],
        'DepartmentID' => $row['DepartmentID'],
        'department_name' => $row['department_name'],
        'course_id'   => $row['course_id'] ,
    ];

    // Capture name once
    
        $name = $row['name'] ?? '';
    
}

if (empty($subjects)) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'No subjects found']);
} else {
    echo json_encode([
        'success'  => true,
        'student_id'  => $student_id,
        'name'     => $name,
        'teacher'  => $teacherFlag,
        'subjects' => $subjects
        
    ]);
}

$stmt->close();
$db->close();
