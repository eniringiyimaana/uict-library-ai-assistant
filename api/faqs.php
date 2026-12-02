<?php
/**
 * faqs.php - FAQ CRUD and Query Management API
 * Supports GET (list/search), POST (create), PUT (update), and DELETE (delete).
 */

require_once dirname(__DIR__) . '/config/config.php';

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed.']);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];

// Check authentication for modifying endpoints
if ($method !== 'GET') {
    session_start();
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized. Please login.']);
        exit();
    }
}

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
            $stmt = $db->prepare("SELECT * FROM faqs WHERE id = :id");
            $stmt->execute(['id' => $id]);
            $faq = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($faq) {
                http_response_code(200);
                echo json_encode([
                    'id' => (int)$faq['id'],
                    'question' => $faq['question'],
                    'answer' => $faq['answer'],
                    'category' => $faq['category'],
                    'keywords' => $faq['keywords'],
                    'is_active' => (bool)$faq['is_active'],
                    'times_asked' => (int)$faq['times_asked'],
                    'created_at' => $faq['created_at'],
                    'updated_at' => $faq['updated_at']
                ]);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'FAQ not found.']);
            }
        } else {
            $search = isset($_GET['q']) ? trim($_GET['q']) : '';
            if ($search) {
                $stmt = $db->prepare("SELECT * FROM faqs WHERE question LIKE :search OR answer LIKE :search OR keywords LIKE :search ORDER BY id DESC");
                $stmt->execute(['search' => '%' . $search . '%']);
            } else {
                $stmt = $db->query("SELECT * FROM faqs ORDER BY id DESC");
            }
            $faqs = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $result = [];
            foreach ($faqs as $faq) {
                $result[] = [
                    'id' => (int)$faq['id'],
                    'question' => $faq['question'],
                    'answer' => $faq['answer'],
                    'category' => $faq['category'],
                    'keywords' => $faq['keywords'],
                    'is_active' => (bool)$faq['is_active'],
                    'times_asked' => (int)$faq['times_asked'],
                    'created_at' => $faq['created_at'],
                    'updated_at' => $faq['updated_at']
                ];
            }
            http_response_code(200);
            echo json_encode($result);
        }
        break;

    case 'POST':
        $input = json_decode(file_get_contents("php://input"), true);
        $question = isset($input['question']) ? trim($input['question']) : '';
        $answer = isset($input['answer']) ? trim($input['answer']) : '';
        $category = isset($input['category']) ? trim($input['category']) : 'General Information';
        $keywords = isset($input['keywords']) ? trim($input['keywords']) : '';

        if (empty($question) || empty($answer)) {
            http_response_code(400);
            echo json_encode(['error' => 'Question and Answer are required.']);
            exit();
        }

        $stmt = $db->prepare("INSERT INTO faqs (question, answer, category, keywords, is_active) VALUES (:question, :answer, :category, :keywords, 1)");
        $success = $stmt->execute([
            'question' => $question,
            'answer' => $answer,
            'category' => $category,
            'keywords' => $keywords
        ]);
        
        if ($success) {
            http_response_code(201);
            echo json_encode(['success' => true, 'message' => 'FAQ created successfully.', 'id' => $db->lastInsertId()]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to create FAQ.']);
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
            echo json_encode(['error' => 'FAQ ID is required for updates.']);
            exit();
        }

        $input = json_decode(file_get_contents("php://input"), true);
        $question = isset($input['question']) ? trim($input['question']) : '';
        $answer = isset($input['answer']) ? trim($input['answer']) : '';
        $category = isset($input['category']) ? trim($input['category']) : 'General Information';
        $keywords = isset($input['keywords']) ? trim($input['keywords']) : '';
        $is_active = isset($input['is_active']) ? (int)$input['is_active'] : 1;

        if (empty($question) || empty($answer)) {
            http_response_code(400);
            echo json_encode(['error' => 'Question and Answer are required.']);
            exit();
        }

        $stmt = $db->prepare("UPDATE faqs SET question = :question, answer = :answer, category = :category, keywords = :keywords, is_active = :is_active WHERE id = :id");
        $success = $stmt->execute([
            'id' => $id,
            'question' => $question,
            'answer' => $answer,
            'category' => $category,
            'keywords' => $keywords,
            'is_active' => $is_active
        ]);
        
        if ($success) {
            http_response_code(200);
            echo json_encode(['success' => true, 'message' => 'FAQ updated successfully.']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to update FAQ.']);
        }
        break;

    case 'DELETE':
        if (!$id) {
            $input = json_decode(file_get_contents("php://input"), true);
            if (isset($input['id'])) {
                $id = (int)$input['id'];
            }
        }
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'FAQ ID is required for deletion.']);
            exit();
        }

        $stmt = $db->prepare("DELETE FROM faqs WHERE id = :id");
        $success = $stmt->execute(['id' => $id]);
        
        if ($success) {
            http_response_code(200);
            echo json_encode(['success' => true, 'message' => 'FAQ deleted successfully.']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to delete FAQ.']);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method Not Allowed']);
        break;
}
?>