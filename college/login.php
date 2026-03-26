<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

include 'db_connection.php';

$input = json_decode(file_get_contents('php://input'), true);
$user_id = isset($input['user_id']) ? trim($input['user_id']) : '';
$password = isset($input['password']) ? $input['password'] : '';

if ($user_id === '' || $password === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing credentials']);
    exit;
}

$stmt = $db->prepare('SELECT user_id, name, password,id, is_teacher,Departmenthead FROM app_users WHERE user_id = ? LIMIT 1');
if (!$stmt) {
    error_log('Prepare failed: ' . $db->error);
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error']);
    $db->close();
    exit;
}

$stmt->bind_param('s', $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    // Prototype logic: password must equal the stored NaNumber
    if ($password === $row['password']) {
        echo json_encode([
            'success' => true,
            'data' => [
                'user_id' => $row['user_id'],
                'name' => $row['name'],
                'password' => $row['password'],
                'student_id' => $row['id'],
                'is_teacher' => (int)$row['is_teacher'],
                'Departmenthead' => (int)$row['Departmenthead']
            ]
        ]);
    } else {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Invalid credentials']);
    }
} else {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'User not found']);
}

$stmt->close();
$db->close();
