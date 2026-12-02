<?php
/**
 * feedback.php - Submit User Feedback API Endpoint
 * Processes log feedback updates (helpful / not helpful comments).
 */

require_once dirname(__DIR__) . '/config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed. Use POST.']);
    exit();
}

$inputData = file_get_contents('php://input');
$data = json_decode($inputData, true);

$logId = isset($data['logId']) ? (int)$data['logId'] : 0;
$feedback = isset($data['feedback']) ? (int)$data['feedback'] : null;
$comment = isset($data['comment']) ? trim($data['comment']) : '';

if ($logId <= 0 || ($feedback !== 1 && $feedback !== -1)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid feedback parameters.']);
    exit();
}

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed.']);
    exit();
}

try {
    $stmt = $db->prepare("UPDATE logs SET user_feedback = :feedback, feedback_comment = :comment WHERE id = :id");
    $success = $stmt->execute([
        'id' => $logId,
        'feedback' => $feedback,
        'comment' => $comment
    ]);
    
    if ($success) {
        http_response_code(200);
        echo json_encode(['success' => true, 'message' => 'Feedback saved successfully.']);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to save feedback.']);
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>