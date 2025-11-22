<?php
/**
 * REFACTORED requests.php
 * Works with the new database schema for teachers to manage leave requests.
 */
require_once __DIR__ . '/../utils/session.php';
require_once __DIR__ . '/../../../config/db.php';
checkSession('teacher');
header('Content-Type: application/json');

if (!isset($pdo)) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "DB connection not available"]);
    exit;
}

$teacherId = $_SESSION['user']['id'];

try {
    // Check if the teacher is a class teacher and get their assigned class ID
    $stmt = $pdo->prepare("SELECT id FROM classes WHERE teacher_id = ?");
    $stmt->execute([$teacherId]);
    $classTeacherInfo = $stmt->fetch(PDO::FETCH_ASSOC);
    $isClassTeacher = (bool)$classTeacherInfo;
    $classId = $isClassTeacher ? $classTeacherInfo['id'] : null;

    $action = $_GET['action'] ?? 'pending';
    
    // --- ACTIONS TO FETCH DROPDOWN DATA (REFACTORED) ---
    if ($action === 'listClasses') {
        $sql = "
            SELECT c.id, CONCAT(c.name, ' - ', deg.abbreviation) AS full_name
            FROM classes c
            JOIN degrees deg ON c.degree_id = deg.id  -- <<< FIX
            ORDER BY full_name ASC
        ";
        $stmt = $pdo->query($sql);
        echo json_encode(["success" => true, "data" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit;
    }
    if ($action === 'listDepartments') {
        $stmt = $pdo->query("SELECT id, name FROM departments ORDER BY name ASC");
        echo json_encode(["success" => true, "data" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit;
    }
    if ($action === 'listDegrees') {
        $stmt = $pdo->query("SELECT id, name FROM degrees ORDER BY name ASC");
        echo json_encode(["success" => true, "data" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit;
    }

    // --- MAIN ACTION SWITCH ---
    switch ($action) {
        case 'pending':
        case 'history':
            if (!$isClassTeacher) {
                http_response_code(403);
                echo json_encode(["success" => false, "message" => "Permission denied."]);
                exit;
            }
            $statusCondition = ($action === 'pending') ? "lr.status = 'pending'" : "lr.status != 'pending'";
            $query = "
                SELECT lr.id, u.name AS student_name, lr.from_date, lr.to_date, lr.reason, lr.status, lr.review_comment
                FROM leave_requests lr
                JOIN users u ON lr.student_id = u.id
                WHERE lr.class_id = ? AND $statusCondition
                ORDER BY lr.created_at DESC";
            $stmt = $pdo->prepare($query);
            $stmt->execute([$classId]);
            echo json_encode(["success" => true, "requests" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;
            
        case 'absent':
            $today = date('Y-m-d');
            $classFilter = $_GET['class_id'] ?? null;
            $degreeFilter = $_GET['degree_id'] ?? null; // <-- CHANGED

            $params = [$today, $today]; 
            $whereClauses = ["lr.status = 'approved'", "(? BETWEEN lr.from_date AND lr.to_date OR lr.from_date = ?)"];

            if (!empty($classFilter)) {
                $whereClauses[] = "c.id = ?";
                $params[] = $classFilter;
            }

            // --- THIS IS THE CHANGED LOGIC ---
            if (!empty($degreeFilter)) {
                $whereClauses[] = "deg.id = ?"; // Filter by degree.id
                $params[] = $degreeFilter;
            }
            // --- END OF CHANGE ---

            $query = "
                SELECT 
                    u.name AS student_name,
                    CONCAT(
                        SUBSTRING_INDEX(c.name, ' - ', 1),
                        ' - ',
                        deg.abbreviation,
                        ' - ',
                        SUBSTRING_INDEX(c.name, ' - ', -1)
                    ) AS class_name
                FROM leave_requests lr
                JOIN users u ON lr.student_id = u.id
                JOIN classes c ON lr.class_id = c.id
                JOIN degrees deg ON c.degree_id = deg.id

                -- We no longer need the JOINs to programs or departments
                -- We also no longer need GROUP BY, as the duplicates are gone

                WHERE " . implode(' AND ', $whereClauses) . "

                ORDER BY class_name, u.name
            ";

            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            echo json_encode(["success" => true, "requests" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        case 'approve':
        case 'reject':
            if (!$isClassTeacher) {
                http_response_code(403);
                echo json_encode(["success" => false, "message" => "Permission denied."]);
                exit;
            }
            $requestId = (int)($_POST['request_id'] ?? 0);
            $comment = trim($_POST['comment'] ?? '');

            if (!$requestId) {
                http_response_code(400);
                echo json_encode(["success" => false, "message" => "Invalid request ID."]);
                exit;
            }
            
            $status = ($action === 'approve') ? 'approved' : 'rejected';
            
            // Security check: ensure the request belongs to the teacher's class
            $stmt = $pdo->prepare("UPDATE leave_requests SET status = ?, reviewed_by = ?, review_comment = ? WHERE id = ? AND class_id = ?");
            $stmt->execute([$status, $teacherId, $comment, $requestId, $classId]);
            
            echo json_encode(["success" => true, "message" => "Request has been {$status}."]);
            break;

        default:
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Invalid action specified."]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Database error: " . $e->getMessage()]);
}
?>