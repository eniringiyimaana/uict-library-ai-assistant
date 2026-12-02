<?php
/**
 * stats.php - System Statistics API Endpoint
 * Aggregates logs, hits, and feedback stats, returning JSON data for charts.
 */

require_once dirname(__DIR__) . '/config/config.php';

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed.']);
    exit();
}

$stats = [
    'total_questions' => 0,
    'faq_count' => 0,
    'ai_count' => 0,
    'both_count' => 0,
    'avg_response_time_ms' => 0,
    'satisfaction_rate' => 85,
    'popular_faqs' => [],
    'category_breakdown' => [],
    'last_7_days' => []
];

try {
    // Total questions
    $stmt = $db->query("SELECT COUNT(*) as total FROM logs");
    $stats['total_questions'] = (int)$stmt->fetchColumn();
    
    // FAQ vs AI breakdown
    $stmt = $db->query("SELECT response_source, COUNT(*) as count FROM logs GROUP BY response_source");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        if ($row['response_source'] === 'faq_database') {
            $stats['faq_count'] = (int)$row['count'];
        } else if (strpos($row['response_source'], 'ai_') === 0) {
            $stats['ai_count'] += (int)$row['count'];
        }
    }
    
    // Average response time
    $stmt = $db->query("SELECT AVG(response_time_ms) as avg_time FROM logs WHERE response_time_ms IS NOT NULL");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['avg_response_time_ms'] = $row && $row['avg_time'] ? round((float)$row['avg_time']) : 0;
    
    // Satisfaction rate
    $stmt = $db->query("SELECT COUNT(*) as total, SUM(CASE WHEN user_feedback = 1 THEN 1 ELSE 0 END) as helpful FROM logs WHERE user_feedback IS NOT NULL");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row && $row['total'] > 0) {
        $stats['satisfaction_rate'] = round(((int)$row['helpful'] / (int)$row['total']) * 100);
    }
    
    // Popular FAQs
    $stmt = $db->query("SELECT question, times_asked FROM faqs WHERE times_asked > 0 ORDER BY times_asked DESC LIMIT 5");
    $stats['popular_faqs'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Category breakdown
    $stmt = $db->query("SELECT category as name, SUM(times_asked) as value FROM faqs GROUP BY category HAVING value > 0");
    $stats['category_breakdown'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Last 7 days
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-{$i} days"));
        $label = date('M j', strtotime("-{$i} days"));
        
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM logs WHERE DATE(created_at) = :date");
        $stmt->execute(['date' => $date]);
        $total = (int)$stmt->fetchColumn();
        
        $stmt = $db->prepare("SELECT COUNT(*) as faq FROM logs WHERE DATE(created_at) = :date AND response_source = 'faq_database'");
        $stmt->execute(['date' => $date]);
        $faq = (int)$stmt->fetchColumn();
        
        $stats['last_7_days'][] = [
            'date' => $label,
            'Total' => $total,
            'Database' => $faq
        ];
    }
    
    http_response_code(200);
    echo json_encode($stats);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>