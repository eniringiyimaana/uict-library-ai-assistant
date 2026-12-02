<?php
/**
 * categories.php - FAQ Categories API
 * Returns the list of active FAQ categories.
 */

require_once dirname(__DIR__) . '/config/config.php';

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed.']);
    exit();
}

try {
    $stmt = $db->query("SELECT id, name, description, icon, display_order FROM categories WHERE is_active = 1 ORDER BY display_order ASC");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $result = [];
    foreach ($categories as $cat) {
        $result[] = [
            'id' => (int)$cat['id'],
            'name' => $cat['name'],
            'description' => $cat['description'],
            'icon' => $cat['icon'],
            'display_order' => (int)$cat['display_order']
        ];
    }
    
    http_response_code(200);
    echo json_encode($result);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>