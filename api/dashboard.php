<?php
require_once '../config/db.php';
requireAuth();

$pdo = getDBConnection();

$stats = [];

// Total events
$stats['total_events'] = $pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();
// Total students
$stats['total_students'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
// Total staff
$stats['total_staff'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'staff'")->fetchColumn();
// Total registrations
$stats['total_registrations'] = $pdo->query("SELECT COUNT(*) FROM event_registrations WHERE registration_status != 'cancelled'")->fetchColumn();
// Total departments
$stats['total_departments'] = $pdo->query("SELECT COUNT(*) FROM departments")->fetchColumn();
// Total participants
$stats['total_participants'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'participant'")->fetchColumn();

// Upcoming events count
$stats['upcoming_events'] = $pdo->query("SELECT COUNT(*) FROM events WHERE status = 'upcoming'")->fetchColumn();
// Completed events count
$stats['completed_events'] = $pdo->query("SELECT COUNT(*) FROM events WHERE status = 'completed'")->fetchColumn();

// Events by department (for chart)
$dept_chart = $pdo->query("
    SELECT d.department_name, COUNT(e.id) as event_count
    FROM departments d
    LEFT JOIN events e ON e.department_id = d.id
    GROUP BY d.id, d.department_name
    ORDER BY event_count DESC
")->fetchAll();
$stats['dept_chart'] = $dept_chart;

// Recent registrations
$recent_regs = $pdo->query("
    SELECT er.created_at, u.name as user_name, u.role as user_role, e.event_name
    FROM event_registrations er
    JOIN users u ON er.user_id = u.id
    JOIN events e ON er.event_id = e.id
    ORDER BY er.created_at DESC LIMIT 8
")->fetchAll();
$stats['recent_registrations'] = $recent_regs;

// Recent events
$recent_events = $pdo->query("
    SELECT e.id, e.event_name, e.event_date, e.status, e.location, d.department_name
    FROM events e
    LEFT JOIN departments d ON e.department_id = d.id
    ORDER BY e.created_at DESC LIMIT 5
")->fetchAll();
$stats['recent_events'] = $recent_events;

// Monthly registration trend (last 6 months)
$trend = $pdo->query("
    SELECT DATE_FORMAT(created_at, '%b %Y') as month, COUNT(*) as count
    FROM event_registrations
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY YEAR(created_at), MONTH(created_at)
    ORDER BY created_at ASC
")->fetchAll();
$stats['trend'] = $trend;

sendJSON(['success' => true, 'data' => $stats]);
