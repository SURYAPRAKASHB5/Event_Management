<?php
require_once '../config/db.php';
requireAuth();

$pdo    = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];
$role   = $_SESSION['role'];

switch ($method) {
    case 'GET':
        $id = $_GET['id'] ?? null;
        if ($id) {
            $stmt = $pdo->prepare("SELECT e.*, d.department_name, u.name as staff_name,
                (SELECT COUNT(*) FROM event_registrations WHERE event_id = e.id AND registration_status != 'cancelled') as registered_count
                FROM events e
                LEFT JOIN departments d ON e.department_id = d.id
                LEFT JOIN users u ON e.staff_id = u.id
                WHERE e.id = ?");
            $stmt->execute([$id]);
            $event = $stmt->fetch();
            sendJSON(['success' => true, 'data' => $event]);
        }

        $sql    = "SELECT e.*, d.department_name, u.name as staff_name,
                   (SELECT COUNT(*) FROM event_registrations WHERE event_id = e.id AND registration_status != 'cancelled') as registered_count
                   FROM events e
                   LEFT JOIN departments d ON e.department_id = d.id
                   LEFT JOIN users u ON e.staff_id = u.id
                   WHERE 1=1";
        $params = [];

        if ($role === 'staff') {
            $sql    .= " AND e.staff_id = ?";
            $params[] = $_SESSION['user_id'];
        }
        if (!empty($_GET['status'])) {
            $sql    .= " AND e.status = ?";
            $params[] = $_GET['status'];
        }
        $sql .= " ORDER BY e.event_date DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        sendJSON(['success' => true, 'data' => $stmt->fetchAll()]);
        break;

    case 'POST':
        requireAuth(['admin', 'staff']);
        $data     = json_decode(file_get_contents('php://input'), true);
        $required = ['event_name', 'event_date'];
        foreach ($required as $f) {
            if (empty($data[$f])) sendJSON(['success' => false, 'message' => "Field '$f' is required."], 400);
        }
        $stmt = $pdo->prepare("INSERT INTO events (event_name, description, event_date, location, department_id, staff_id, capacity, registration_deadline, status) VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->execute([
            $data['event_name'],
            $data['description'] ?? '',
            $data['event_date'],
            $data['location'] ?? '',
            $data['department_id'] ?? null,
            $data['staff_id'] ?? null,
            $data['capacity'] ?? 100,
            $data['registration_deadline'] ?? null,
            $data['status'] ?? 'upcoming'
        ]);
        sendJSON(['success' => true, 'message' => 'Event created.', 'id' => $pdo->lastInsertId()]);
        break;

    case 'PUT':
        requireAuth(['admin', 'staff']);
        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['id'])) sendJSON(['success' => false, 'message' => 'Event ID required.'], 400);
        $stmt = $pdo->prepare("UPDATE events SET event_name=?, description=?, event_date=?, location=?, department_id=?, staff_id=?, capacity=?, registration_deadline=?, status=? WHERE id=?");
        $stmt->execute([
            $data['event_name'],
            $data['description'] ?? '',
            $data['event_date'],
            $data['location'] ?? '',
            $data['department_id'] ?? null,
            $data['staff_id'] ?? null,
            $data['capacity'] ?? 100,
            $data['registration_deadline'] ?? null,
            $data['status'] ?? 'upcoming',
            $data['id']
        ]);
        sendJSON(['success' => true, 'message' => 'Event updated.']);
        break;

    case 'DELETE':
        requireAuth(['admin']);
        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['id'])) sendJSON(['success' => false, 'message' => 'Event ID required.'], 400);
        $pdo->prepare("DELETE FROM events WHERE id = ?")->execute([$data['id']]);
        sendJSON(['success' => true, 'message' => 'Event deleted.']);
        break;

    default:
        sendJSON(['success' => false, 'message' => 'Method not allowed.'], 405);
}
