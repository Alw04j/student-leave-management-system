<?php
require_once __DIR__ . '/../utils/session.php';
require_once __DIR__ . '/../../../config/db.php';

checkSession('student');

$action = $_SERVER['REQUEST_METHOD'] === 'POST' ? 'submit' : ($_GET['action'] ?? null);
$userId = $_SESSION['user']['id'];
$baseUrl = '/student_leave_system_complete/public'; // Consider defining this in a central config file

try {
    switch ($action) {
        case 'submit':
    header('Content-Type: text/html');
    $from_date_str = $_POST['from_date'] ?? '';
    $to_date_str = $_POST['to_date'] ?? '';
    $reason = trim($_POST['reason'] ?? '');
    $leaveType = $_POST['leave_type'] ?? 'single';

    // --- DATE VALIDATION ---
    $from_date_obj = DateTime::createFromFormat('Y-m-d', $from_date_str);
    if (!$from_date_obj || $from_date_obj->format('Y-m-d') !== $from_date_str) {
        header("Location: {$baseUrl}/student/dashboard.php?message=Invalid 'From' date provided.&status=error");
        exit;
    }

    // *** THIS IS THE RESTORED VALIDATION CHECK ***
    $today = new DateTime();
    $today->setTime(0, 0, 0); // Set time to midnight for accurate date comparison
    if ($from_date_obj < $today) {
        header("Location: {$baseUrl}/student/dashboard.php?message=Leave requests cannot be for a past date.&status=error");
        exit;
    }

    if ($leaveType === 'single') {
        $to_date_str = $from_date_str;
    }
    
    $to_date_obj = DateTime::createFromFormat('Y-m-d', $to_date_str);
    if (!$to_date_obj || $to_date_obj->format('Y-m-d') !== $to_date_str) {
        header("Location: {$baseUrl}/student/dashboard.php?message=Invalid 'To' date provided.&status=error");
        exit;
    }

    if (empty($reason)) {
        header("Location: {$baseUrl}/student/dashboard.php?message=Reason for leave is required.&status=error");
        exit;
    }

    if ($from_date_obj > $to_date_obj) {
        header("Location: {$baseUrl}/student/dashboard.php?message=Start date cannot be after the end date.&status=error");
        exit;
    }
    // --- END VALIDATION ---

    $stmt = $pdo->prepare("SELECT class_id FROM students WHERE user_id = ?");
    $stmt->execute([$userId]);
    $classId = $stmt->fetchColumn();

    if (!$classId) {
        header("Location: {$baseUrl}/student/dashboard.php?message=You are not assigned to a class.&status=error");
        exit;
    }

    $stmt = $pdo->prepare("INSERT INTO leave_requests (student_id, class_id, from_date, to_date, reason) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$userId, $classId, $from_date_str, $to_date_str, $reason]);

    header("Location: {$baseUrl}/student/dashboard.php?message=Leave request submitted successfully&status=success");
    exit;

        case 'list':
            header('Content-Type: application/json');
            // --- IMPROVED QUERY ---
            // Fetches the reviewer's name for a better UX on the dashboard
            $stmt = $pdo->prepare("
                SELECT 
                    lr.id, 
                    lr.from_date, 
                    lr.to_date, 
                    lr.reason, 
                    lr.status, 
                    lr.review_comment,
                    u.name AS reviewer_name
                FROM leave_requests lr
                LEFT JOIN users u ON lr.reviewed_by = u.id
                WHERE lr.student_id = ? 
                ORDER BY lr.created_at DESC
            ");
            $stmt->execute([$userId]);
            $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($requests);
            break;

        default:
            header('Content-Type: application/json');
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Invalid action."]);
            break;
    }
} catch (PDOException $e) {
    // Gracefully handle database errors for both actions
    if ($action === 'submit') {
        header('Content-Type: text/html');
        header("Location: {$baseUrl}/student/dashboard.php?message=A database error occurred. Please try again.&status=error");
    } else {
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Database error: " . $e->getMessage()]);
    }
    exit;
}