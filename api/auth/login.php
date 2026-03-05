<?php
require_once '../../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    if (empty($data['username']) || empty($data['password'])) {
        sendJSON(['success' => false, 'message' => 'Username and password are required.'], 400);
    }

    $pdo  = getDBConnection();
    $stmt = $pdo->prepare("SELECT id, name, email, username, password, role, department_id FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$data['username'], $data['username']]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($data['password'], $user['password'])) {
        sendJSON(['success' => false, 'message' => 'Invalid username or password.'], 401);
    }

    // Set session
    $_SESSION['user_id']       = $user['id'];
    $_SESSION['name']          = $user['name'];
    $_SESSION['email']         = $user['email'];
    $_SESSION['username']      = $user['username'];
    $_SESSION['role']          = $user['role'];
    $_SESSION['department_id'] = $user['department_id'];

    sendJSON([
        'success' => true,
        'message' => 'Login successful.',
        'user'    => [
            'id'            => $user['id'],
            'name'          => $user['name'],
            'email'         => $user['email'],
            'username'      => $user['username'],
            'role'          => $user['role'],
            'department_id' => $user['department_id'],
        ]
    ]);
} else {
    sendJSON(['success' => false, 'message' => 'Method not allowed.'], 405);
}
