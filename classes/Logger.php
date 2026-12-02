<?php
/**
 * Logger.php - Logging & Statistics Analytics Operations
 * Coordinates the recording of student logs, unresolved queues, feedback ratings, and metrics calculations.
 */

class Logger {
    private $db;

    public function __construct($dbConnection) {
        $this->db = $dbConnection;
    }

    /**
     * Log user interaction
     * Returns the ID of the inserted log row
     */
    public function logInteraction($sessionId, $question, $response, $source, $confidence, $ip, $userAgent, $responseTimeMs) {
        if (!$this->db) return 0;

        $stmt = $this->db->prepare("
            INSERT INTO logs (session_id, user_question, response, response_source, confidence_score, user_ip, user_agent, response_time_ms) 
            VALUES (:session_id, :user_question, :response, :response_source, :confidence_score, :user_ip, :user_agent, :response_time_ms)
        ");
        
        $stmt->execute([
            'session_id' => $sessionId,
            'user_question' => $question,
            'response' => $response,
            'response_source' => $source,
            'confidence_score' => $confidence,
            'user_ip' => $ip,
            'user_agent' => $userAgent,
            'response_time_ms' => $responseTimeMs
        ]);

        return $this->db->lastInsertId();
    }

    /**
     * Update log feedback thumbs value and comment
     */
    public function submitFeedback($logId, $feedback, $comment = '') {
        $stmt = $this->db->prepare("
            UPDATE logs 
            SET user_feedback = :feedback, feedback_comment = :comment 
            WHERE id = :id
        ");
        return $stmt->execute([
            'id' => $logId,
            'feedback' => $feedback,
            'comment' => $comment
        ]);
    }

    /**
     * Log unanswered question to unresolved fallbacks queue
     */
    public function logUnansweredQuestion($question, $aiAnswer = '') {
        $stmt = $this->db->prepare("
            INSERT INTO unanswered_questions (question, ai_answer, status) 
            VALUES (:question, :ai_answer, 'pending')
        ");
        return $stmt->execute([
            'question' => $question,
            'ai_answer' => $aiAnswer
        ]);
    }

    public function getPendingUnanswered() {
        $stmt = $this->db->prepare("SELECT * FROM unanswered_questions WHERE status = 'pending' ORDER BY id DESC");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function updateUnansweredStatus($id, $status, $notes, $adminUser) {
        $stmt = $this->db->prepare("
            UPDATE unanswered_questions 
            SET status = :status, admin_notes = :notes, reviewed_by = :reviewed_by, reviewed_at = CURRENT_TIMESTAMP 
            WHERE id = :id
        ");
        return $stmt->execute([
            'id' => $id,
            'status' => $status,
            'notes' => $notes,
            'reviewed_by' => $adminUser
        ]);
    }

    public function getLogs($search = '', $limit = 100) {
        if ($search !== '') {
            $stmt = $this->db->prepare("
                SELECT * FROM logs 
                WHERE user_question LIKE :search OR response LIKE :search OR user_ip LIKE :search 
                ORDER BY created_at DESC LIMIT :limit
            ");
            $stmt->bindValue(':search', '%' . $search . '%', PDO::PARAM_STR);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
        } else {
            $stmt = $this->db->prepare("SELECT * FROM logs ORDER BY created_at DESC LIMIT :limit");
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
        }
        return $stmt->fetchAll();
    }

    /**
     * Compute statistics summaries for administrative dashboards
     */
    public function getSystemStats() {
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

        // 1. Core aggregations
        $stmt = $this->db->prepare("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN response_source = 'faq_database' THEN 1 ELSE 0 END) as faq,
                SUM(CASE WHEN response_source = 'ai_gemini' THEN 1 ELSE 0 END) as ai,
                SUM(CASE WHEN response_source = 'both' THEN 1 ELSE 0 END) as both_src,
                AVG(response_time_ms) as avg_time
            FROM logs
        ");
        $stmt->execute();
        $aggregates = $stmt->fetch();

        if ($aggregates && $aggregates['total'] > 0) {
            $stats['total_questions'] = (int)$aggregates['total'];
            $stats['faq_count'] = (int)$aggregates['faq'];
            $stats['ai_count'] = (int)$aggregates['ai'];
            $stats['both_count'] = (int)$aggregates['both_src'];
            $stats['avg_response_time_ms'] = round((float)$aggregates['avg_time']);
        }

        // 2. Compute satisfaction score (Helpful votes / All casted votes)
        $stmt = $this->db->prepare("
            SELECT 
                COUNT(*) as total_votes,
                SUM(CASE WHEN user_feedback = 1 THEN 1 ELSE 0 END) as helpful
            FROM logs 
            WHERE user_feedback IS NOT NULL
        ");
        $stmt->execute();
        $votes = $stmt->fetch();
        if ($votes && $votes['total_votes'] > 0) {
            $stats['satisfaction_rate'] = round(((int)$votes['helpful'] / (int)$votes['total_votes']) * 100);
        }

        // 3. Top asked FAQs
        $stmt = $this->db->prepare("SELECT question, times_asked FROM faqs ORDER BY times_asked DESC LIMIT 5");
        $stmt->execute();
        $stats['popular_faqs'] = $stmt->fetchAll();

        // 4. Categories breakdown metrics
        $stmt = $this->db->prepare("
            SELECT category as name, SUM(times_asked) as value 
            FROM faqs 
            GROUP BY category
        ");
        $stmt->execute();
        $stats['category_breakdown'] = $stmt->fetchAll();

        // 5. Query counts over previous 7 days
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            $label = date('M j', strtotime("-{$i} days"));
            
            $stmt = $this->db->prepare("
                SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN response_source = 'faq_database' THEN 1 ELSE 0 END) as faq
                FROM logs 
                WHERE DATE(created_at) = :date
            ");
            $stmt->execute(['date' => $date]);
            $dayLogs = $stmt->fetch();

            $stats['last_7_days'][] = [
                'date' => $label,
                'Total' => (int)$dayLogs['total'],
                'Database' => (int)$dayLogs['faq']
            ];
        }

        return $stats;
    }
}
