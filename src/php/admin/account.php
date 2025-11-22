<?php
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
        // --- LIST CASE (no changes) ---
        case 'list':
            $sql = "
                SELECT 
                    u.id, u.name, u.email, u.role, s.class_id, t.department_id, d.name AS department_name,
                    -- THIS IS THE CORRECTED FORMAT
                    CONCAT(
                        SUBSTRING_INDEX(c.name, ' - ', 1),  -- This gets '1st Year'
                        ' - ',
                        deg.abbreviation,                   -- This gets 'BCA'
                        ' - ',
                        SUBSTRING_INDEX(c.name, ' - ', -1)   -- This gets 'A'
                    ) AS class_name
                FROM users u
                LEFT JOIN students s ON u.id = s.user_id
                LEFT JOIN classes c ON s.class_id = c.id
                LEFT JOIN degrees deg ON c.degree_id = deg.id  -- <<< FIX: Join degrees from classes
                LEFT JOIN teachers t ON u.id = t.user_id
                LEFT JOIN departments d ON t.department_id = d.id
                ORDER BY u.id DESC
            ";
            $stmt = $pdo->query($sql);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;

        // --- CREATE CASE (no changes) ---
        case 'create':
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $role = $_GET['role'] ?? null;
            $password_hash = password_hash('password', PASSWORD_DEFAULT);

            if (empty($name) || empty($email) || !$role) {
                http_response_code(400);
                echo json_encode(["success" => false, "message" => "Name, email, and role are required."]);
                exit;
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                http_response_code(400);
                echo json_encode(["success" => false, "message" => "Invalid email format. Please include an '@' symbol."]);
                exit;
            }

            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $password_hash, $role]);
            $user_id = $pdo->lastInsertId();

            if ($role === 'student') {
                $class_id = (int)($_POST['class_id'] ?? 0);
                if (!$class_id) { $pdo->rollBack(); http_response_code(400); echo json_encode(["success" => false, "message" => "Class is required for students."]); exit; }
                $stmt = $pdo->prepare("INSERT INTO students (user_id, class_id) VALUES (?, ?)");
                $stmt->execute([$user_id, $class_id]);
            } elseif ($role === 'teacher') {
                $department_id = (int)($_POST['department_id'] ?? 0);
                if (!$department_id) { $pdo->rollBack(); http_response_code(400); echo json_encode(["success" => false, "message" => "Department is required for teachers."]); exit; }
                $stmt = $pdo->prepare("INSERT INTO teachers (user_id, department_id) VALUES (?, ?)");
                $stmt->execute([$user_id, $department_id]);
            }
            
            $pdo->commit();
            echo json_encode(["success" => true, "message" => "User created successfully. Default password is 'password'."]);
            break;

        // --- NEW IMPORT CASE ---
        // --- REPLACE THE ENTIRE 'import' CASE WITH THIS ---
        case 'import':
            if (!isset($_FILES['user_csv']) || $_FILES['user_csv']['error'] !== UPLOAD_ERR_OK) {
                http_response_code(400);
                echo json_encode(["success" => false, "message" => "CSV file upload failed."]);
                exit;
            }

            $file = $_FILES['user_csv']['tmp_name'];
            $handle = fopen($file, "r");
            if ($handle === FALSE) {
                http_response_code(500);
                echo json_encode(["success" => false, "message" => "Could not open CSV file."]);
                exit;
            }

            // Step 1: Fetch all validation data in advance for efficiency
            $validClassIds = $pdo->query("SELECT id FROM classes")->fetchAll(PDO::FETCH_COLUMN);
            $validDeptIds = $pdo->query("SELECT id FROM departments")->fetchAll(PDO::FETCH_COLUMN);
            $existingEmails = $pdo->query("SELECT email FROM users")->fetchAll(PDO::FETCH_COLUMN);
            
            $pdo->beginTransaction();
            
            $password_hash = password_hash('password', PASSWORD_DEFAULT);
            $successCount = 0;
            $errorReport = [];

            // Prepare statements
            $userStmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)");
            $studentStmt = $pdo->prepare("INSERT INTO students (user_id, class_id) VALUES (?, ?)");
            $teacherStmt = $pdo->prepare("INSERT INTO teachers (user_id, department_id) VALUES (?, ?)");
            
            $rowNumber = 0;
            $header = fgetcsv($handle, 1000, ","); // Read header
            // Create a map of header names to column indexes for flexibility
            $headerMap = array_flip($header); 

            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                $rowNumber++;
                $rowErrors = [];
                
                // Map data to variables using the header map
                $name = trim($data[$headerMap['name']] ?? '');
                $email = trim($data[$headerMap['email']] ?? '');
                $role = trim($data[$headerMap['role']] ?? '');
                $class_id = !empty($data[$headerMap['class_id']]) ? (int)$data[$headerMap['class_id']] : null;
                $department_id = !empty($data[$headerMap['department_id']]) ? (int)$data[$headerMap['department_id']] : null;

                // Step 2: Validate each piece of data
                if (empty($name) || empty($email) || empty($role)) {
                    $rowErrors[] = "Missing required fields (name, email, role).";
                }
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $rowErrors[] = "Invalid email format.";
                }
                if (in_array($email, $existingEmails)) {
                    $rowErrors[] = "Email already exists in the system.";
                }
                if (!in_array($role, ['student', 'teacher', 'admin'])) {
                    $rowErrors[] = "Invalid role specified.";
                }
                if ($role === 'student' && (empty($class_id) || !in_array($class_id, $validClassIds))) {
                    $rowErrors[] = "Invalid or missing Class ID '$class_id'.";
                }
                if ($role === 'teacher' && (empty($department_id) || !in_array($department_id, $validDeptIds))) {
                    $rowErrors[] = "Invalid or missing Department ID '$department_id'.";
                }

                // Step 3: Process the row based on validation
                if (empty($rowErrors)) {
                    try {
                        $userStmt->execute([$name, $email, $password_hash, $role]);
                        $user_id = $pdo->lastInsertId();

                        if ($role === 'student') {
                            $studentStmt->execute([$user_id, $class_id]);
                        } elseif ($role === 'teacher') {
                            $teacherStmt->execute([$user_id, $department_id]);
                        }
                        
                        $successCount++;
                        $existingEmails[] = $email; // Add email to list to prevent duplicates within the same file
                    } catch (Exception $e) {
                        // Catch rare database errors during insert
                        $errorReport[] = "Row " . ($rowNumber + 1) . " ($name): Database error on insert - " . $e->getMessage();
                    }
                } else {
                    // Compile a detailed error message for the failed row
                    $errorReport[] = "Row " . ($rowNumber + 1) . " ($name): " . implode(', ', $rowErrors);
                }
            }
            fclose($handle);

            $pdo->commit();
            
            // Step 4: Send a detailed JSON response
            $message = "Import complete. $successCount user(s) added successfully.";
            if (!empty($errorReport)) {
                $message .= " " . count($errorReport) . " row(s) failed.";
            }
            
            echo json_encode([
                "success" => true, 
                "message" => $message,
                "details" => [
                    "success_count" => $successCount,
                    "errors" => $errorReport
                ]
            ]);
            break;
            
        // --- UPDATE CASE (no changes) ---
        case 'update':
            $id = (int)($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $class_id = (int)($_POST['class_id'] ?? 0);
            $department_id = (int)($_POST['department_id'] ?? 0);

            if (!$id || empty($name) || empty($email)) { http_response_code(400); echo json_encode(["success" => false, "message" => "Invalid input for update."]); exit; }

            $pdo->beginTransaction();
            $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
            $stmt->execute([$name, $email, $id]);

            $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
            $stmt->execute([$id]);
            $role = $stmt->fetchColumn();

            if ($role === 'student') {
                $stmt = $pdo->prepare("UPDATE students SET class_id = ? WHERE user_id = ?");
                $stmt->execute([$class_id > 0 ? $class_id : null, $id]);
            } elseif ($role === 'teacher') {
                $stmt = $pdo->prepare("UPDATE teachers SET department_id = ? WHERE user_id = ?");
                $stmt->execute([$department_id > 0 ? $department_id : null, $id]);
            }
            
            $pdo->commit();
            echo json_encode(["success" => true, "message" => "User updated successfully."]);
            break;
            
        // --- DELETE CASE (no changes) ---
        case 'delete':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) { http_response_code(400); echo json_encode(["success" => false, "message" => "Invalid ID for deletion."]); exit; }
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(["success" => true, "message" => "User deleted successfully."]);
            break;

        default:
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Invalid action."]);
    }
} catch (Exception $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Database error: " . $e->getMessage()]);
}
?>