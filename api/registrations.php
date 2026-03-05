<?php
require_once '../config/db.php';
requireAuth();

$pdo    = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];
$role   = $_SESSION['role'];

switch ($method) {
    case 'GET':
        $event_id = $_GET['event_id'] ?? null;
        $user_id  = $_GET['user_id']  ?? null;

        $sql    = "SELECT er.*, u.name, u.email, u.username, u.role as user_role, e.event_name, e.event_date, e.location
                   FROM event_registrations er
                   JOIN users u ON er.user_id = u.id
                   JOIN events e ON er.event_id = e.id
                   WHERE 1=1";
        $params = [];

        if ($role === 'student' || $role === 'participant') {
            $sql    .= " AND er.user_id = ?";
            $params[] = $_SESSION['user_id'];
        } elseif ($event_id) {
            $sql    .= " AND er.event_id = ?";
            $params[] = $event_id;
        } elseif ($user_id) {
            $sql    .= " AND er.user_id = ?";
            $params[] = $user_id;
        }
        $sql .= " ORDER BY er.created_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        sendJSON(['success' => true, 'data' => $stmt->fetchAll()]);
        break;

    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['event_id'])) sendJSON(['success' => false, 'message' => 'Event ID required.'], 400);
        
        $uid = $data['user_id'] ?? $_SESSION['user_id'];

        // Check for duplicate
        $dup = $pdo->prepare("SELECT id FROM event_registrations WHERE user_id = ? AND event_id = ?");
        $dup->execute([$uid, $data['event_id']]);
        if ($dup->fetch()) sendJSON(['success' => false, 'message' => 'Already registered for this event.'], 409);

        // Check capacity
        $cap = $pdo->prepare("SELECT capacity FROM events WHERE id = ?");
        $cap->execute([$data['event_id']]);
        $event = $cap->fetch();
        $cnt   = $pdo->prepare("SELECT COUNT(*) as cnt FROM event_registrations WHERE event_id = ? AND registration_status != 'cancelled'");
        $cnt->execute([$data['event_id']]);
        $count = $cnt->fetch()['cnt'];
        if ($event && $count >= $event['capacity']) {
            sendJSON(['success' => false, 'message' => 'Event is at full capacity.'], 400);
        }

        $stmt = $pdo->prepare("INSERT INTO event_registrations (user_id, event_id, registration_status) VALUES (?, ?, 'confirmed')");
        $stmt->execute([$uid, $data['event_id']]);
        sendJSON(['success' => true, 'message' => 'Registration successful!', 'id' => $pdo->lastInsertId()]);
        break;

    case 'PUT':
        requireAuth(['admin', 'staff']);
        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['id'])) sendJSON(['success' => false, 'message' => 'Registration ID required.'], 400);
        $stmt = $pdo->prepare("UPDATE event_registrations SET attendance_status = ?, registration_status = ? WHERE id = ?");
        $stmt->execute([$data['attendance_status'] ?? 'not_marked', $data['registration_status'] ?? 'confirmed', $data['id']]);
        sendJSON(['success' => true, 'message' => 'Registration updated.']);
        break;

    case 'DELETE':
        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['id'])) sendJSON(['success' => false, 'message' => 'Registration ID required.'], 400);
        $pdo->prepare("DELETE FROM event_registrations WHERE id = ?")->execute([$data['id']]);
        sendJSON(['success' => true, 'message' => 'Registration cancelled.']);
        break;

    default:
        sendJSON(['success' => false, 'message' => 'Method not allowed.'], 405);
}
