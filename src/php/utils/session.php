<?php
session_start();

// Base URL of your project relative to XAMPP's htdocs
$baseUrl = '/student_leave_system_complete/public';

/**
 * Check if user is logged in and optionally check role.
 *
 * @param string|null $expectedRole Expected role ('admin', 'student', 'teacher')
 */
function checkSession($expectedRole = null) {
    global $baseUrl;

    // If no user is logged in, redirect to login page.
    if (!isset($_SESSION['user'])) {
        header("Location: {$baseUrl}/index.php");
        exit;
    }

    $userRole = $_SESSION['user']['role'];

    // If an expected role is provided, check if the user has it.
    if ($expectedRole && $userRole !== $expectedRole) {
        // Redirect to their correct dashboard if their role doesn't match the expected role.
        switch ($userRole) {
            case 'admin':
                header("Location: {$baseUrl}/admin/dashboard.php");
                break;
            case 'student':
                header("Location: {$baseUrl}/student/dashboard.php");
                break;
            case 'teacher':
                header("Location: {$baseUrl}/teacher/dashboard.php");
                break;
            default:
                header("Location: {$baseUrl}/index.php");
        }
        exit;
    }
}

/**
 * Get current user info safely
 */
function currentUser() {
    return $_SESSION['user'] ?? null;
}

function currentUserId() {
    return $_SESSION['user']['id'] ?? null;
}