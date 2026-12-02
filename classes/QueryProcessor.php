<?php
/**
 * QueryProcessor.php - Core Library Q&A State Machine Coordinator
 * Implements the core architecture: Cache -> Database Search -> Gemini AI Fallback -> Log Result.
 */

class QueryProcessor {
    private $faqHandler;
    private $geminiAPI;
    private $logger;
    private $cache;

    public function __construct($dbConnection) {
        $this->faqHandler = new FAQHandler($dbConnection);
        $this->geminiAPI = new GeminiAPI();
        $this->logger = new Logger($dbConnection);
        
        // Cache expired after 30 minutes
        $this->cache = new ResponseCache(1800); 
    }

    /**
     * Coordinate FAQ Processing Pipeline
     * Returns associative array containing answer, source, confidence, and transaction ID
     */
    public function processQuestion($question, $sessionId, $ipAddress = '127.0.0.1', $userAgent = 'Unknown') {
        $startTime = microtime(true);
        $query = trim($question);

        if (empty($query)) {
            return ['error' => 'Question cannot be empty.'];
        }

        // 1. Check response cache to speed up repetitive queries
        $cachedResponse = $this->cache->get($query);
        if ($cachedResponse !== null) {
            // Log interaction but indicate cache utilization in logs
            $responseTimeMs = round((microtime(true) - $startTime) * 1000);
            
            $logId = $this->logger->logInteraction(
                $sessionId, 
                $query, 
                $cachedResponse['answer'], 
                $cachedResponse['source'], 
                $cachedResponse['confidence'], 
                $ipAddress, 
                $userAgent, 
                $responseTimeMs
            );

            return [
                'answer' => $cachedResponse['answer'],
                'source' => $cachedResponse['source'],
                'confidence' => $cachedResponse['confidence'],
                'logId' => $logId
            ];
        }

        // Load configuration confidence threshold
        $threshold = (float)(getenv('CONFIDENCE_THRESHOLD') ?: 0.35);

        // 2. Search exact matched FAQs in relational tables
        $dbMatch = $this->faqHandler->searchFAQ($query, $threshold);

        if ($dbMatch !== null) {
            $faq = $dbMatch['faq'];
            $confidence = $dbMatch['confidence'];
            
            // Increment FAQ asked frequency counter
            $this->faqHandler->incrementTimesAsked($faq['id']);

            $responseTimeMs = round((microtime(true) - $startTime) * 1000);
            
            // Log transaction
            $logId = $this->logger->logInteraction(
                $sessionId, 
                $query, 
                $faq['answer'], 
                'faq_database', 
                $confidence, 
                $ipAddress, 
                $userAgent, 
                $responseTimeMs
            );

            $response = [
                'answer' => $faq['answer'],
                'source' => 'faq_database',
                'confidence' => $confidence,
                'logId' => $logId
            ];

            // Save in cache
            $this->cache->set($query, $response);
            return $response;
        }

        // 3. Fallback: Call Google Gemini API
        $aiAnswer = $this->geminiAPI->generateResponse($query);
        
        $responseTimeMs = round((microtime(true) - $startTime) * 1000);

        // Write to log
        $logId = $this->logger->logInteraction(
            $sessionId, 
            $query, 
            $aiAnswer, 
            'ai_gemini', 
            0.0, 
            $ipAddress, 
            $userAgent, 
            $responseTimeMs
        );

        // Log to unanswered fallback queue for administrative review
        $this->logger->logUnansweredQuestion($query, $aiAnswer);

        $response = [
            'answer' => $aiAnswer,
            'source' => 'ai_gemini',
            'confidence' => 0.0,
            'logId' => $logId
        ];

        // Cache the AI response as well to avoid repeating expensive API calls
        $this->cache->set($query, $response);

        return $response;
    }
}
