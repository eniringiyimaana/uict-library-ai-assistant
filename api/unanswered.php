<?php
/**
 * unanswered.php - Unanswered Questions Queue API
 * Supports GET (listing fallback questions) and PUT (updating queue item status).
 */

require_once dirname(__DIR__) . '/config/config.php';

// Check authentication
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized. Please login.']);
    exit();
}

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed.']);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];

// Extract ID
$id = null;
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
} else {
    $path_info = isset($_SERVER['PATH_INFO']) ? $_SERVER['PATH_INFO'] : '';
    if (!empty($path_info)) {
        $parts = explode('/', trim($path_info, '/'));
        if (isset($parts[0]) && is_numeric($parts[0])) {
            $id = (int)$parts[0];
        }
    }
}

switch ($method) {
    case 'GET':
        if ($id) {
            $stmt = $db->prepare("SELECT * FROM unanswered_questions WHERE id = :id");
            $stmt->execute(['id' => $id]);
            $item = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($item) {
                http_response_code(200);
                echo json_encode([
                    'id' => (int)$item['id'],
                    'question' => $item['question'],
                    'ai_answer' => $item['ai_answer'],
                    'status' => $item['status'],
                    'admin_notes' => $item['admin_notes'],
                    'created_at' => $item['created_at'],
                    'reviewed_at' => $item['reviewed_at'],
                    'reviewed_by' => $item['reviewed_by']
                ]);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Question not found.']);
            }
        } else {
            $stmt = $db->prepare("SELECT * FROM unanswered_questions ORDER BY id DESC");
            $stmt->execute();
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $result = [];
            foreach ($items as $item) {
                $result[] = [
                    'id' => (int)$item['id'],
                    'question' => $item['question'],
                    'ai_answer' => $item['ai_answer'],
                    'status' => $item['status'],
                    'admin_notes' => $item['admin_notes'],
                    'created_at' => $item['created_at'],
                    'reviewed_at' => $item['reviewed_at'],
                    'reviewed_by' => $item['reviewed_by']
                ];
            }
            
            http_response_code(200);
            echo json_encode($result);
        }
        break;

    case 'PUT':
        if (!$id) {
            $input = json_decode(file_get_contents("php://input"), true);
            if (isset($input['id'])) {
                $id = (int)$input['id'];
            }
        }
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'Question ID is required.']);
            exit();
        }

        $input = json_decode(file_get_contents("php://input"), true);
        $status = isset($input['status']) ? trim($input['status']) : '';
        $admin_notes = isset($input['admin_notes']) ? trim($input['admin_notes']) : '';
        $reviewer = isset($_SESSION['admin_username']) ? $_SESSION['admin_username'] : 'admin';

        if (empty($status)) {
            http_response_code(400);
            echo json_encode(['error' => 'Status is required.']);
            exit();
        }

        $stmt = $db->prepare("UPDATE unanswered_questions SET status = :status, admin_notes = :notes, reviewed_by = :reviewer, reviewed_at = NOW() WHERE id = :id");
        $success = $stmt->execute([
            'id' => $id,
            'status' => $status,
            'notes' => $admin_notes,
            'reviewer' => $reviewer
        ]);
        
        if ($success) {
            http_response_code(200);
            echo json_encode(['success' => true, 'message' => 'Status updated successfully.']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to update status.']);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method Not Allowed']);
        break;
}
?>