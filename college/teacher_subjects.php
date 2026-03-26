<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

include 'db_connection.php';

$teacher_id = $_GET['teacher_id'] ?? '';
if (empty($teacher_id)) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing teacher_id']);
    $db->close();
    exit;
}

$stmt = $db->prepare("
SELECT DISTINCT
  co.id  AS course_offering_id,
  c.id   AS course_id,
  c.name AS course_name,
  t.full_name AS teacher_name
FROM teachers t
JOIN teaching_assignments ti ON ti.teacher_id = t.id
JOIN course_offerings co ON ti.course_offering_id = co.id
JOIN courses c ON co.course_id = c.id
JOIN sections se ON se.id = co.section_id
JOIN departments d ON d.id = se.department_id
WHERE t.id = ?
ORDER BY c.name ASC
");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['error' => 'DB prepare failed']);
    $db->close();
    exit;
}

$stmt->bind_param('s', $teacher_id);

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
        'course_offering_id' => isset($r['course_offering_id']) ? (string)$r['course_offering_id'] : '',
        'course_id' => isset($r['course_id']) ? (string)$r['course_id'] : '',
        'course_name' => $r['course_name'] ?? '',
        'teacher_name' => $r['teacher_name'] ?? '',
    ];
}

$stmt->close();
$db->close();

http_response_code(200);
echo json_encode($out);
