<?php
/**
 * search.php - FAQ Direct Search API Endpoint
 * Exposes searchable list of active FAQs matching query text parameters.
 */

require_once dirname(__DIR__) . '/config/config.php';

$query = isset($_GET['q']) ? trim($_GET['q']) : '';

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed.']);
    exit();
}

try {
    if ($query) {
        $stmt = $db->prepare("SELECT id, question, answer, category, is_active, keywords FROM faqs WHERE (question LIKE :query OR keywords LIKE :query) AND is_active = 1 ORDER BY times_asked DESC LIMIT 10");
        $stmt->execute(['query' => '%' . $query . '%']);
    } else {
        $stmt = $db->query("SELECT id, question, answer, category, is_active, keywords FROM faqs WHERE is_active = 1 ORDER BY times_asked DESC LIMIT 10");
    }
    
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($results as &$row) {
        $row['is_active'] = (int)$row['is_active'];
    }
    
    http_response_code(200);
    echo json_encode($results);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>