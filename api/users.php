<?php
require_once '../config/db.php';
requireAuth(); // Base auth — further checks per method

$pdo    = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Admin sees everyone; staff can read staff list (for event assignment dropdowns)
        $role_sess = $_SESSION['role'];
        $role       = $_GET['role'] ?? null;
        $dept       = $_GET['department_id'] ?? null;

        // Staff can only read other staff (for event coordinator dropdown)
        if ($role_sess === 'staff' && $role !== 'staff') {
            // Limit staff to only see staff list
            $role = 'staff';
        }
        // Students/participants shouldn't access user list at all
        if (in_array($role_sess, ['student','participant'])) {
            sendJSON(['success' => false, 'message' => 'Forbidden.'], 403);
        }

        $sql  = "SELECT u.id, u.name, u.email, u.username, u.role, u.department_id, u.created_at, d.department_name 
                 FROM users u LEFT JOIN departments d ON u.department_id = d.id WHERE 1=1";
        $params = [];
        if ($role) {
            $sql .= " AND u.role = ?";
            $params[] = $role;
        }
        if ($dept) {
            $sql .= " AND u.department_id = ?";
            $params[] = $dept;
        }
        $sql .= " ORDER BY u.created_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        sendJSON(['success' => true, 'data' => $stmt->fetchAll()]);
        break;

    case 'POST':
        requireAuth(['admin']);
        $data = json_decode(file_get_contents('php://input'), true);
        $required = ['name', 'email', 'username', 'password', 'role'];
        foreach ($required as $f) {
            if (empty($data[$f])) sendJSON(['success' => false, 'message' => "Field '$f' is required."], 400);
        }
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
        $check->execute([$data['email'], $data['username']]);
        if ($check->fetch()) sendJSON(['success' => false, 'message' => 'Email or username already exists.'], 409);

        $hashed = password_hash($data['password'], PASSWORD_DEFAULT);
        $stmt   = $pdo->prepare("INSERT INTO users (name, email, username, password, role, department_id) VALUES (?,?,?,?,?,?)");
        $stmt->execute([$data['name'], $data['email'], $data['username'], $hashed, $data['role'], $data['department_id'] ?? null]);
        sendJSON(['success' => true, 'message' => 'User created.', 'id' => $pdo->lastInsertId()]);
        break;

    case 'PUT':
        requireAuth(['admin']);
        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['id'])) sendJSON(['success' => false, 'message' => 'User ID required.'], 400);
        $sql = "UPDATE users SET name=?, email=?, role=?, department_id=?";
        $params = [$data['name'], $data['email'], $data['role'], $data['department_id'] ?? null];
        if (!empty($data['password'])) {
            $sql .= ", password=?";
            $params[] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        $sql .= " WHERE id=?";
        $params[] = $data['id'];
        $pdo->prepare($sql)->execute($params);
        sendJSON(['success' => true, 'message' => 'User updated.']);
        break;

    case 'DELETE':
        requireAuth(['admin']);
        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['id'])) sendJSON(['success' => false, 'message' => 'User ID required.'], 400);
        if ($data['id'] == $_SESSION['user_id']) {
            sendJSON(['success' => false, 'message' => 'Cannot delete your own account.'], 400);
        }
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$data['id']]);
        sendJSON(['success' => true, 'message' => 'User deleted.']);
        break;

    default:
        sendJSON(['success' => false, 'message' => 'Method not allowed.'], 405);
}
