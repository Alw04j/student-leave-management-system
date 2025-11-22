<?php
// login.php
require_once __DIR__ . '/../../../config/db.php';
session_start();

// Get POST data
$role = $_POST['role'] ?? '';
$email = $_POST['email'] ?? '';
$pw = $_POST['password'] ?? '';

// Basic validation
if (!$role || !$email || !$pw) {
    header('Location: /student_leave_system_complete/public/index.php');
    exit;
}

// Check user in database
$stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? AND role = ? LIMIT 1');
$stmt->execute([$email, $role]);
$user = $stmt->fetch();

if ($user && password_verify($pw, $user['password_hash'])) {
    // Prevent session fixation
    session_regenerate_id(true);

    // Store user info in session (matches checkSession)
    $_SESSION['user'] = [
        'id' => $user['id'],
        'role' => $user['role'],
        'name' => $user['name']
    ];

    // Redirect based on role
    switch ($user['role']) {
        case 'student':
            header('Location: /student_leave_system_complete/public/student/dashboard.php');
            break;
        case 'teacher':
            header('Location: /student_leave_system_complete/public/teacher/dashboard.php');
            break;
        case 'admin':
            header('Location: /student_leave_system_complete/public/admin/dashboard.php');
            break;
        default:
            header('Location: /student_leave_system_complete/public/index.php');
    }
    exit;
} else {
    // Invalid credentials, redirect back to the login page with an error flag
    header('Location: /student_leave_system_complete/public/index.php?error=invalid');
    exit;
}
?>