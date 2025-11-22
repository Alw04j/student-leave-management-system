<?php
/**
 * Manages Degrees (e.g., BSc, BCA, MSc).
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

$action = $_GET['action'] ?? $_SERVER['REQUEST_METHOD'];

try {
    switch (strtoupper($action)) {
        case 'GET': // List degrees
            $stmt = $pdo->query("SELECT id, name, abbreviation, level FROM degrees ORDER BY name ASC");
            echo json_encode(["success" => true, "data" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        case 'POST': // Create degree
            $name = trim($_POST['name'] ?? '');
            $abbreviation = trim($_POST['abbreviation'] ?? '');
            $level = trim($_POST['level'] ?? '');

            if (empty($name) || empty($abbreviation) || empty($level)) {
                http_response_code(400);
                echo json_encode(["success" => false, "message" => "All fields are required."]);
                exit;
            }

            $stmt = $pdo->prepare("INSERT INTO degrees (name, abbreviation, level) VALUES (?, ?, ?)");
            $stmt->execute([$name, $abbreviation, $level]);
            echo json_encode(["success" => true, "message" => "Degree created successfully."]);
            break;

        // --- ADDED THIS CASE ---
        case 'DELETE':
            // The frontend sends data as 'application/x-www-form-urlencoded' in the body
            parse_str(file_get_contents("php://input"), $vars);
            $id = (int)($vars['id'] ?? 0);

            if (!$id) {
                http_response_code(400);
                echo json_encode(["success" => false, "message" => "Invalid ID for deletion."]);
                exit;
            }
            
            $stmt = $pdo->prepare("DELETE FROM degrees WHERE id = :id");
            $stmt->execute([':id' => $id]);
            echo json_encode(["success" => true, "message" => "Degree deleted successfully."]);
            break;
        // --- END OF ADDED CASE ---
        
        default:
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Invalid action."]);
    }
} catch (PDOException $e) {
    // --- IMPROVED ERROR HANDLING ---
    if ($e->getCode() == '23000') {
        // Handle foreign key or unique constraint violations
        if (strtoupper($action) === 'DELETE') {
             http_response_code(409); // Conflict
             echo json_encode(["success"=>false, "message"=>"Cannot delete this degree. It is being used by one or more programs or classes."]);
        } else if (strtoupper($action) === 'POST') {
             http_response_code(409); // Conflict
             echo json_encode(["success"=>false, "message"=>"A degree with this name or abbreviation may already exist."]);
        } else {
             http_response_code(409); // Conflict
             echo json_encode(["success"=>false, "message"=>"Database integrity error: " . $e->getMessage()]);
        }
    } else {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Database error: " . $e->getMessage()]);
    }
}
?>