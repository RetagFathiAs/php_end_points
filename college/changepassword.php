<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

include 'db_connection.php';

$input = json_decode(file_get_contents('php://input'), true);
$userId    = isset($input['userId']) ? trim($input['userId']) : '';
$oldPass   = isset($input['oldPassword']) ? $input['oldPassword'] : '';
$newPass   = isset($input['newPassword']) ? $input['newPassword'] : '';

if ($userId === '' || $oldPass === '' || $newPass === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing fields']);
    exit;
}

// In your schema, password is both the identifier and password (prototype)
$stmt = $db->prepare('SELECT user_id, password FROM app_users WHERE user_id = ? LIMIT 1');
$stmt->bind_param('s', $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    // Check old password equals stored password (prototype logic)
    if ($oldPass === $row['password']) {
        // Update password to new password
        $update = $db->prepare('UPDATE app_users SET password = ? WHERE user_id = ?');
        $update->bind_param('ss', $newPass, $row['user_id']);
        if ($update->execute()) {
            echo json_encode(['success' => true, 'message' => 'Password changed']);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Update failed']);
        }
        $update->close();
    } else {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Old password incorrect']);
    }
} else {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'User not found']);
}

$stmt->close();
$db->close();
