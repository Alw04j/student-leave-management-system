<?php
require_once __DIR__ . '/../utils/session.php';
require_once __DIR__ . '/../../../config/db.php';

checkSession('admin');
header('Content-Type: application/json');

if (!isset($pdo)) {
    http_response_code(500);
    echo json_encode(["success"=>false,"message"=>"DB connection not available"]);
    exit;
}

$action = $_GET['action'] ?? 'list';

try {
    switch($action) {
        case 'list':
            // --- CHANGE: Select the 'abbreviation' column ---
            $stmt = $pdo->query("SELECT id, name, abbreviation FROM departments ORDER BY name ASC");
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;

        case 'create':
            $name = trim($_POST['dept_name'] ?? '');
            // --- CHANGE: Get the 'abbreviation' from the form ---
            $abbreviation = trim($_POST['abbreviation'] ?? '');

            if(empty($name) || empty($abbreviation)) {
                http_response_code(400);
                echo json_encode(["success"=>false,"message"=>"Department name and abbreviation are required."]);
                exit;
            }

            $check = $pdo->prepare("SELECT id FROM departments WHERE name = ?");
            $check->execute([$name]);
            if($check->fetch()) {
                http_response_code(409);
                echo json_encode(["success"=>false,"message"=>"Department with this name already exists."]);
                exit;
            }

            // --- CHANGE: Insert the 'abbreviation' into the database ---
            $stmt = $pdo->prepare("INSERT INTO departments (name, abbreviation) VALUES (?, ?)");
            $stmt->execute([$name, $abbreviation]);
            echo json_encode(["success"=>true,"message"=>"Department created successfully."]);
            break;

        case 'update':
            $id = (int)($_POST['id'] ?? 0);
            $name = trim($_POST['dept_name'] ?? '');
            // --- CHANGE: Get the 'abbreviation' for the update ---
            $abbreviation = trim($_POST['abbreviation'] ?? '');

            if(!$id || empty($name) || empty($abbreviation)) {
                http_response_code(400);
                echo json_encode(["success"=>false,"message"=>"Invalid input."]);
                exit;
            }

            // --- CHANGE: Update both 'name' and 'abbreviation' ---
            $stmt = $pdo->prepare("UPDATE departments SET name = ?, abbreviation = ? WHERE id = ?");
            $stmt->execute([$name, $abbreviation, $id]);
            echo json_encode(["success"=>true,"message"=>"Department updated successfully."]);
            break;

        case 'delete':
            // This part is already correct and needs no changes
            $id = (int)($_POST['id'] ?? 0);
            if(!$id) { /* ... error handling ... */ }
            $stmt = $pdo->prepare("DELETE FROM departments WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(["success"=>true,"message"=>"Department deleted."]);
            break;

        default:
            http_response_code(400);
            echo json_encode(["success"=>false,"message"=>"Invalid action"]);
    }
} catch(Exception $e) {
    http_response_code(500);
    echo json_encode(["success"=>false,"message"=>$e->getMessage()]);
}
?>
