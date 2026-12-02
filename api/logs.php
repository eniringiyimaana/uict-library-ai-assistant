<?php
/**
 * logs.php - Student Interactions Log API
 * Returns list of historical system inquiry interactions.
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

$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 100;

try {
    if ($search) {
        $stmt = $db->prepare("SELECT * FROM logs WHERE user_question LIKE :search OR response LIKE :search OR user_ip LIKE :search ORDER BY created_at DESC LIMIT :limit");
        $stmt->bindValue(':search', '%' . $search . '%', PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
    } else {
        $stmt = $db->prepare("SELECT * FROM logs ORDER BY created_at DESC LIMIT :limit");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
    }
    
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $result = [];
    foreach ($logs as $log) {
        $result[] = [
            'id' => (int)$log['id'],
            'session_id' => $log['session_id'],
            'user_question' => $log['user_question'],
            'response' => $log['response'],
            'response_source' => $log['response_source'],
            'confidence_score' => $log['confidence_score'] !== null ? (float)$log['confidence_score'] : null,
            'user_ip' => $log['user_ip'],
            'user_agent' => $log['user_agent'],
            'response_time_ms' => (int)$log['response_time_ms'],
            'user_feedback' => $log['user_feedback'] !== null ? (int)$log['user_feedback'] : null,
            'feedback_comment' => $log['feedback_comment'],
            'created_at' => $log['created_at']
        ];
    }
    
    http_response_code(200);
    echo json_encode($result);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>