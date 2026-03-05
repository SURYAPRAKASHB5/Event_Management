<?php
require_once '../config/db.php';
requireAuth(['admin', 'staff']);

$pdo  = getDBConnection();
$type = $_GET['type'] ?? 'event_wise';

switch ($type) {
    case 'event_wise':
        $data = $pdo->query("
            SELECT e.event_name, e.event_date, e.location, e.status,
                   COUNT(er.id) as total_registered,
                   SUM(CASE WHEN er.attendance_status = 'present' THEN 1 ELSE 0 END) as attended,
                   e.capacity
            FROM events e
            LEFT JOIN event_registrations er ON e.id = er.event_id AND er.registration_status != 'cancelled'
            GROUP BY e.id
            ORDER BY e.event_date DESC
        ")->fetchAll();
        sendJSON(['success' => true, 'type' => 'event_wise', 'data' => $data]);
        break;

    case 'department_wise':
        $data = $pdo->query("
            SELECT d.department_name,
                   COUNT(DISTINCT e.id) as total_events,
                   COUNT(DISTINCT er.id) as total_registrations,
                   COUNT(DISTINCT u.id) as total_students
            FROM departments d
            LEFT JOIN events e ON e.department_id = d.id
            LEFT JOIN event_registrations er ON er.event_id = e.id AND er.registration_status != 'cancelled'
            LEFT JOIN users u ON u.department_id = d.id AND u.role = 'student'
            GROUP BY d.id
            ORDER BY total_registrations DESC
        ")->fetchAll();
        sendJSON(['success' => true, 'type' => 'department_wise', 'data' => $data]);
        break;

    case 'attendance':
        $event_id = $_GET['event_id'] ?? null;
        $sql  = "SELECT u.name, u.email, u.username, u.role as user_role, e.event_name,
                        er.attendance_status, er.registration_status, er.created_at
                 FROM event_registrations er
                 JOIN users u ON er.user_id = u.id
                 JOIN events e ON er.event_id = e.id WHERE 1=1";
        $params = [];
        if ($event_id) {
            $sql    .= " AND er.event_id = ?";
            $params[] = $event_id;
        }
        $sql .= " ORDER BY e.event_date DESC, u.name";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        sendJSON(['success' => true, 'type' => 'attendance', 'data' => $stmt->fetchAll()]);
        break;

    default:
        sendJSON(['success' => false, 'message' => 'Unknown report type.'], 400);
}
