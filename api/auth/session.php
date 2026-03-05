<?php
require_once '../../config/db.php';

// Return current session user info
if (isset($_SESSION['user_id'])) {
    sendJSON([
        'success'       => true,
        'logged_in'     => true,
        'user' => [
            'id'            => $_SESSION['user_id'],
            'name'          => $_SESSION['name'],
            'email'         => $_SESSION['email'],
            'username'      => $_SESSION['username'],
            'role'          => $_SESSION['role'],
            'department_id' => $_SESSION['department_id'],
        ]
    ]);
} else {
    sendJSON(['success' => true, 'logged_in' => false]);
}
