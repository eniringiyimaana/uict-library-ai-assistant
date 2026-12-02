<?php
/**
 * FAQHandler.php - FAQ Curations & Knowledge Base Operations
 * Coordinates fulltext search queries, matches, category lists, and CRUD entries.
 */

class FAQHandler {
    private $db;

    public function __construct($dbConnection) {
        $this->db = $dbConnection;
    }

    /**
     * Search the FAQ database for a query
     * Returns matching FAQ and confidence score
     */
    public function searchFAQ($question, $threshold = 0.35) {
        if (!$this->db) return null;

        // Clean and tokenize the user's question
        $query = trim($question);
        
        // 1. First attempt: Try Fulltext index match (MySQL fulltext boolean search)
        try {
            $stmt = $this->db->prepare("
                SELECT *, MATCH(question, answer, keywords) AGAINST (:query IN NATURAL LANGUAGE MODE) AS relevance 
                FROM faqs 
                WHERE is_active = 1 
                HAVING relevance > 0 
                ORDER BY relevance DESC 
                LIMIT 1
            ");
            $stmt->execute(['query' => $query]);
            $match = $stmt->fetch();

            if ($match) {
                // Normalize relevance score to a 0.0-1.0 confidence score
                $confidence = min(0.95, 0.3 + ($match['relevance'] / 10));
                
                if ($confidence >= $threshold) {
                    return [
                        'faq' => $match,
                        'confidence' => $confidence
                    ];
                }
            }
        } catch (PDOException $e) {
            // Fallback if fulltext index is not fully supported or throws error
            error_log("Fulltext search fallback: " . $e->getMessage());
        }

        // 2. Second attempt: Keyword matching algorithm
        $faqs = $this->getActiveFAQs();
        $stopWords = ["is", "the", "a", "an", "of", "and", "how", "do", "i", "to", "can", "what", "are", "where", "you", "your", "my", "in", "at", "for", "on", "with"];
        
        // Clean user tokens
        $userTokens = array_filter(
            explode(' ', strtolower(preg_replace('/[^\w\s]/', '', $query))),
            function($w) use ($stopWords) {
                return strlen($w) > 1 && !in_array($w, $stopWords);
            }
        );

        if (empty($userTokens)) return null;

        $bestMatch = null;
        $highestScore = 0.0;

        foreach ($faqs as $faq) {
            $faqText = strtolower($faq['question'] . ' ' . $faq['keywords']);
            $matchCount = 0;

            foreach ($userTokens as $token) {
                if (strpos($faqText, $token) !== false) {
                    $matchCount++;
                }
            }

            $score = $matchCount / count($userTokens);

            // Direct substring matches get high bonus scores
            $normalizedFaqQ = strtolower(preg_replace('/[^\w\s]/', '', $faq['question']));
            $normalizedUserQ = strtolower(preg_replace('/[^\w\s]/', '', $query));
            if (strpos($normalizedFaqQ, $normalizedUserQ) !== false || strpos($normalizedUserQ, $normalizedFaqQ) !== false) {
                $score = max($score, 0.85);
            }

            if ($score > $highestScore) {
                $highestScore = $score;
                $bestMatch = $faq;
            }
        }

        if ($bestMatch && $highestScore >= $threshold) {
            return [
                'faq' => $bestMatch,
                'confidence' => $highestScore
            ];
        }

        return null;
    }

    public function incrementTimesAsked($faqId) {
        $stmt = $this->db->prepare("UPDATE faqs SET times_asked = times_asked + 1 WHERE id = :id");
        return $stmt->execute(['id' => $faqId]);
    }

    public function getActiveFAQs() {
        $stmt = $this->db->prepare("SELECT * FROM faqs WHERE is_active = 1");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getAllFAQs($search = '') {
        if ($search !== '') {
            $stmt = $this->db->prepare("SELECT * FROM faqs WHERE question LIKE :search OR answer LIKE :search OR keywords LIKE :search ORDER BY id DESC");
            $stmt->execute(['search' => '%' . $search . '%']);
        } else {
            $stmt = $this->db->prepare("SELECT * FROM faqs ORDER BY id DESC");
            $stmt->execute();
        }
        return $stmt->fetchAll();
    }

    public function getFAQById($id) {
        $stmt = $this->db->prepare("SELECT * FROM faqs WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function createFAQ($question, $answer, $category, $keywords) {
        $stmt = $this->db->prepare("
            INSERT INTO faqs (question, answer, category, keywords) 
            VALUES (:question, :answer, :category, :keywords)
        ");
        return $stmt->execute([
            'question' => $question,
            'answer' => $answer,
            'category' => $category,
            'keywords' => $keywords
        ]);
    }

    public function updateFAQ($id, $question, $answer, $category, $keywords, $is_active) {
        $stmt = $this->db->prepare("
            UPDATE faqs 
            SET question = :question, answer = :answer, category = :category, keywords = :keywords, is_active = :is_active 
            WHERE id = :id
        ");
        return $stmt->execute([
            'id' => $id,
            'question' => $question,
            'answer' => $answer,
            'category' => $category,
            'keywords' => $keywords,
            'is_active' => $is_active
        ]);
    }

    public function deleteFAQ($id) {
        $stmt = $this->db->prepare("DELETE FROM faqs WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    public function getCategories() {
        $stmt = $this->db->prepare("SELECT * FROM categories WHERE is_active = 1 ORDER BY display_order ASC");
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
