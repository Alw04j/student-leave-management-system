<?php
// Add this code to the top of your files
header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1.
header("Pragma: no-cache"); // HTTP 1.0.
header("Expires: 0"); // Proxies.
// public/profile.php
require_once __DIR__ . '/../src/php/utils/session.php';
require_once __DIR__ . '/../src/php/utils/header.php';
checkSession(); // Check if any user is logged in

$userId = $_SESSION['user']['id'];
$userRole = $_SESSION['user']['role'];

// Define the correct dashboard URL based on the user's role
$dashboardUrl = '/student_leave_system_complete/public/';
if ($userRole === 'admin') {
    $dashboardUrl .= 'admin/dashboard.php';
} elseif ($userRole === 'student') {
    $dashboardUrl .= 'student/dashboard.php';
} elseif ($userRole === 'teacher') {
    $dashboardUrl .= 'teacher/dashboard.php';
}

require_once __DIR__ . '/../config/db.php';

// Fetch user data
$stmt = $pdo->prepare("SELECT name, email, role FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle form submission for password change
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Password validation logic here
    if (empty($newPassword) || $newPassword !== $confirmPassword) {
        $message = "New passwords do not match.";
        $status = "error";
    } else {
        // Update password in the database
        $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $updateStmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $updateStmt->execute([$newPasswordHash, $userId]);
        $message = "Password updated successfully.";
        $status = "success";
    }
}
?>

<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>My Profile</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50">
    <main class="max-w-6xl mx-auto p-6">
        <a href="<?php echo $dashboardUrl; ?>" class="text-indigo-600 hover:text-indigo-800">&larr; Back to Dashboard</a>

        <div class="bg-white rounded-lg shadow p-6 mt-4">
            <h1 class="text-3xl font-bold mb-6">My Profile</h1>

            <?php if (isset($message)): ?>
                <div class="p-4 mb-4 rounded-md <?php echo $status === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <div class="space-y-4">
                <div>
                    <h2 class="text-xl font-semibold">User Information</h2>
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($user['name']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                    <p><strong>Role:</strong> <?php echo htmlspecialchars($user['role']); ?></p>
                </div>

                <hr class="my-4" />

                <div>
                    <h2 class="text-xl font-semibold">Change Password</h2>
                    <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="POST" class="mt-4 space-y-4">
                        <div>
                            <label for="new_password" class="block text-sm font-medium text-gray-700">New Password</label>
                            <input type="password" id="new_password" name="new_password" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                        </div>
                        <div>
                            <label for="confirm_password" class="block text-sm font-medium text-gray-700">Confirm New Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                        </div>
                        <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded hover:bg-indigo-700">Change Password</button>
                    </form>
                </div>
            </div>
        </div>
    </main>
</body>
</html>