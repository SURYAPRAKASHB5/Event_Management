<?php
require_once '../../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $required = ['name', 'email', 'username', 'password'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            sendJSON(['success' => false, 'message' => "Field '$field' is required."], 400);
        }
    }

    $pdo = getDBConnection();

    // Check duplicate email/username
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
    $stmt->execute([$data['email'], $data['username']]);
    if ($stmt->fetch()) {
        sendJSON(['success' => false, 'message' => 'Email or username already exists.'], 409);
    }

    $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (name, email, username, password, role) VALUES (?, ?, ?, ?, 'participant')");
    $stmt->execute([$data['name'], $data['email'], $data['username'], $hashedPassword]);

    sendJSON(['success' => true, 'message' => 'Registration successful. You can now login.']);
} else {
    sendJSON(['success' => false, 'message' => 'Method not allowed.'], 405);
}
