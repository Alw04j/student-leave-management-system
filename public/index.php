<?php
session_start();

$baseUrl = '/student_leave_system_complete/public';

// If already logged in, redirect to the correct dashboard
if (isset($_SESSION['user'])) {
    $role = $_SESSION['user']['role'];
    if ($role === 'admin') {
        header("Location: {$baseUrl}/admin/dashboard.php");
    } elseif ($role === 'teacher') {
        header("Location: {$baseUrl}/teacher/dashboard.php");
    } else {
        header("Location: {$baseUrl}/student/dashboard.php");
    }
    exit();
}

// Check for a login error message from the URL
$error_message = '';
if (isset($_GET['error']) && $_GET['error'] === 'invalid') {
    $error_message = 'Invalid email, password, or role. Please try again.';
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>MAC - Leave System</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <script src="js/tailwindcss.js"></script>
</head>
<body class="min-h-screen bg-gradient-to-b from-indigo-50 to-white flex items-center">
  <div class="max-w-5xl mx-auto p-8">
    <div class="bg-white rounded-2xl shadow-xl grid md:grid-cols-2">
      <div class="p-8">
        <img src="my-logo.png" alt="MACR" class="w-20">
        <h1 class="text-3xl font-bold mt-5">Mar Augusthinose College</h1>
        <p class="mt-3 text-slate-600">Student Leave Management System — clean, mobile-first, and secure.</p>
      </div>
      <div class="p-8 bg-indigo-600 text-white rounded-tr-2xl rounded-br-2xl">
        <h2 class="text-2xl font-semibold">Sign in</h2>

        <?php if (!empty($error_message)): ?>
            <div class="mt-4 bg-red-500 text-white p-3 rounded-md text-sm">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <form action="../src/php/auth/login.php" method="post" class="mt-6 space-y-3">
          <select name="role" required class="w-full p-3 rounded-md text-slate-800">
            <option value="">I'm a...</option><option value="student">Student</option><option value="teacher">Teacher</option><option value="admin">Admin</option>
          </select>
          <input type="email" name="email" placeholder="Email" required class="w-full p-3 rounded-md text-slate-800" />
          <input type="password" name="password" placeholder="Password" required class="w-full p-3 rounded-md text-slate-800" />
          <button class="w-full bg-white text-indigo-600 py-3 rounded-md font-semibold">Sign in</button>
        </form>
      </div>
    </div>
  </div>
</body>
</html>