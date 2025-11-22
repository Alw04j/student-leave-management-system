<?php
/**
 * REFACTORED programs.php
 * Manages the link between degrees and departments to create specific academic programs.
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
                    p.id,
                    -- Build the full, human-readable program name for the frontend
                    CONCAT(deg.name, ' in ', dep.name) AS full_name
                FROM programs p
                JOIN degrees deg ON p.degree_id = deg.id
                JOIN departments dep ON p.department_id = dep.id
                ORDER BY full_name ASC
            ";
            $stmt = $pdo->query($sql);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;

        case 'create':
            $degree_id = (int)($_POST['degree_id'] ?? 0);
            $department_id = (int)($_POST['department_id'] ?? 0);

            if (!$degree_id || !$department_id) {
                http_response_code(400);
                echo json_encode(["success" => false, "message" => "Both Degree and Department are required."]);
                exit;
            }
            
            // Check if this program already exists
            $checkStmt = $pdo->prepare("SELECT id FROM programs WHERE degree_id = :degree_id AND department_id = :department_id");
            $checkStmt->execute([':degree_id' => $degree_id, ':department_id' => $department_id]);
            if($checkStmt->fetch()) {
                 http_response_code(409); // 409 Conflict is appropriate for duplicates
                 echo json_encode(["success" => false, "message" => "This program already exists."]);
                 exit;
            }

            $stmt = $pdo->prepare(
                "INSERT INTO programs (degree_id, department_id) VALUES (:degree_id, :department_id)"
            );
            $stmt->execute([
                ':degree_id' => $degree_id,
                ':department_id' => $department_id
            ]);

            echo json_encode(["success" => true, "message" => "Program created successfully."]);
            break;

        case 'delete':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) {
                http_response_code(400);
                echo json_encode(["success" => false, "message" => "Invalid ID for deletion."]);
                exit;
            }
            $stmt = $pdo->prepare("DELETE FROM programs WHERE id = :id");
            $stmt->execute([':id' => $id]);
            echo json_encode(["success" => true, "message" => "Program deleted successfully."]);
            break;

        default:
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Invalid action."]);
    }
} catch (Exception $e) {
    // Check for foreign key constraint violation on delete
    if ($e->getCode() == '23000') {
        http_response_code(409); // Conflict
        echo json_encode(["success"=>false, "message"=>"Cannot delete this program because it is currently being used by one or more classes."]);
    } else {
        http_response_code(500);
        echo json_encode(["success"=>false, "message"=>"Database error: " . $e->getMessage()]);
    }
}
?>