<?php
/**
 * REFACTORED classes.php
 * Handles the unique teacher assignment constraint.
 */
require_once __DIR__ . '/../utils/session.php';
require_once __DIR__ . '/../../../config/db.php';
checkSession('admin');
header('Content-Type: application/json');

if (!isset($pdo)) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "DB connection not available"]);
    exit;
}

$action = $_GET['action'] ?? 'list';

try {
    switch ($action) {
        case 'list':
            $sql = "
                SELECT 
                    c.id, c.name, c.degree_id, c.teacher_id, u.name AS teacher_name, -- Changed program_id to degree_id
                    CONCAT(
                        SUBSTRING_INDEX(c.name, ' ', 1), 
                        ' ',
                        deg.abbreviation,
                        '-',
                        SUBSTRING_INDEX(c.name, ' - ', -1)
                    ) AS full_name
                FROM classes c
                JOIN degrees deg ON c.degree_id = deg.id -- JOIN degrees directly
                LEFT JOIN users u ON c.teacher_id = u.id
                ORDER BY c.id DESC
            ";
            $stmt = $pdo->query($sql);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;

        case 'create':
            $degree_id = (int)($_POST['degree_id'] ?? 0); // <-- CHANGED from program_id
            $year = (int)($_POST['year'] ?? 0);
            $division = trim($_POST['division'] ?? '');
            $teacher_id = (int)($_POST['teacher_id'] ?? 0);

            if (!$degree_id || !$year || empty($division)) { // <-- CHANGED
                http_response_code(400);
                echo json_encode(["success" => false, "message" => "Degree, Year, and Division are required."]); // <-- CHANGED
                exit;
            }

            $yearText = ["", "1st", "2nd", "3rd"][$year] ?? "$year" . "th";
            $className = $yearText . " Year - " . $division;

            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO classes (degree_id, name, teacher_id) VALUES (:degree_id, :name, :teacher_id)" // <-- CHANGED
                );
                $stmt->execute([
                    ':degree_id' => $degree_id, // <-- CHANGED
                    ':name' => $className,
                    ':teacher_id' => $teacher_id > 0 ? $teacher_id : null
                ]);
                echo json_encode(["success" => true, "message" => "Class created successfully."]);
            } catch (PDOException $e) {
                if ($e->getCode() == '23000') {
                    http_response_code(409); // Conflict
                    echo json_encode(["success" => false, "message" => "This teacher is already assigned to another class."]);
                } else {
                    throw $e;
                }
            }
            break;

        case 'update':
            $id = (int)($_POST['id'] ?? 0);
            $degree_id = (int)($_POST['degree_id'] ?? 0); // <-- CHANGED from program_id
            $teacher_id = (int)($_POST['teacher_id'] ?? 0);

            if (!$id || !$degree_id) { // <-- CHANGED
                http_response_code(400);
                echo json_encode(["success" => false, "message" => "Class ID and Degree are required for update."]); // <-- CHANGED
                exit;
            }
            
            try {
                $stmt = $pdo->prepare(
                    "UPDATE classes SET degree_id = :degree_id, teacher_id = :teacher_id WHERE id = :id" // <-- CHANGED
                );
                $stmt->execute([
                    ':degree_id' => $degree_id, // <-- CHANGED
                    ':teacher_id' => $teacher_id > 0 ? $teacher_id : null,
                    ':id' => $id
                ]);
                echo json_encode(["success" => true, "message" => "Class updated successfully."]);
            } catch (PDOException $e) {
                if ($e->getCode() == '23000') {
                    http_response_code(409);
                    echo json_encode(["success" => false, "message" => "This teacher is already assigned to another class."]);
                } else {
                    throw $e;
                }
            }
            break;

        case 'delete':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) {
                http_response_code(400);
                echo json_encode(["success" => false, "message" => "Invalid ID for deletion."]);
                exit;
            }
            $stmt = $pdo->prepare("DELETE FROM classes WHERE id = :id");
            $stmt->execute([':id' => $id]);
            echo json_encode(["success" => true, "message" => "Class deleted successfully."]);
            break;

        default:
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Invalid action."]);
    }
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Database error in classes.php: " . $e->getMessage()]);
}
?>