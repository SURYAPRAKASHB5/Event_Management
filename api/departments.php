<?php
require_once '../config/db.php';
requireAuth(); // Any authenticated user can read departments

$pdo    = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // All authenticated users can read departments (needed for event dropdowns)
        $stmt = $pdo->query("SELECT * FROM departments ORDER BY department_name");
        sendJSON(['success' => true, 'data' => $stmt->fetchAll()]);
        break;

    case 'POST':
        requireAuth(['admin']);
        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['department_name'])) {
            sendJSON(['success' => false, 'message' => 'Department name is required.'], 400);
        }
        $stmt = $pdo->prepare("INSERT INTO departments (department_name, description) VALUES (?, ?)");
        $stmt->execute([$data['department_name'], $data['description'] ?? '']);
        sendJSON(['success' => true, 'message' => 'Department created.', 'id' => $pdo->lastInsertId()]);
        break;

    case 'PUT':
        requireAuth(['admin']);
        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['id']) || empty($data['department_name'])) {
            sendJSON(['success' => false, 'message' => 'ID and department name are required.'], 400);
        }
        $stmt = $pdo->prepare("UPDATE departments SET department_name = ?, description = ? WHERE id = ?");
        $stmt->execute([$data['department_name'], $data['description'] ?? '', $data['id']]);
        sendJSON(['success' => true, 'message' => 'Department updated.']);
        break;

    case 'DELETE':
        requireAuth(['admin']);
        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['id'])) {
            sendJSON(['success' => false, 'message' => 'ID is required.'], 400);
        }
        $stmt = $pdo->prepare("DELETE FROM departments WHERE id = ?");
        $stmt->execute([$data['id']]);
        sendJSON(['success' => true, 'message' => 'Department deleted.']);
        break;

    default:
        sendJSON(['success' => false, 'message' => 'Method not allowed.'], 405);
}
