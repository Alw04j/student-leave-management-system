<?php
// src/php/utils/header.php
require_once __DIR__ . '/session.php'; // This path is correct because they are in the same folder.

// Check if a user is logged in
$isLoggedIn = isset($_SESSION['user']);
$userName = $isLoggedIn ? htmlspecialchars($_SESSION['user']['name']) : '';
$userRole = $isLoggedIn ? $_SESSION['user']['role'] : '';

// Define the public base URL
$baseUrl = '/student_leave_system_complete/public';
?>

<header class="bg-white shadow-sm p-4 mb-6 sticky top-0 z-50">
    <div class="max-w-7xl mx-auto flex justify-between items-center">
        <div class="flex items-center space-x-4">
            <h1 class="text-2xl font-bold text-slate-800">Leave Management System</h1>
        </div>

        <nav class="flex items-center space-x-4">
            <?php if ($isLoggedIn): ?>
                <span class="text-slate-600">Welcome, <span class="font-semibold"><?php echo $userName; ?></span></span>
                <a href="<?php echo $baseUrl; ?>/profile.php" class="text-indigo-600 hover:text-indigo-800">My Profile</a>
                <a href="/student_leave_system_complete/src/php/auth/logout.php" class="bg-red-500 text-white px-4 py-2 rounded hover:bg-red-600">Logout</a>
            <?php else: ?>
                <a href="<?php echo $baseUrl; ?>/index.php" class="text-indigo-600 hover:text-indigo-800">Login</a>
            <?php endif; ?>
        </nav>
    </div>
</header>