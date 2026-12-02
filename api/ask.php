<?php
/**
 * ask.php - UICT Library AI Assistant with Groq + Gemini Fallback
 */

// Suppress deprecated warnings
error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Set JSON header
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    echo json_encode(['status' => 'ok']);
    exit();
}

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed. Use POST.']);
    exit();
}

// Get input
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON input']);
    exit();
}

$question = isset($data['question']) ? trim($data['question']) : '';

if (empty($question)) {
    http_response_code(400);
    echo json_encode(['error' => 'Question is required']);
    exit();
}

// Default response
$response = [
    'answer' => "I'm having trouble connecting to my AI services. Please consult the ground floor reference desk in person, dial +256-414-220499, or send an email to library@uict.ac.ug for immediate support.",
    'source' => 'fallback',
    'confidence' => 0
];

try {
    // Load .env
    $envFile = __DIR__ . '/../.env';
    if (file_exists($envFile)) {
        $lines = file($envFile);
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line) || strpos($line, '#') === 0) continue;
            if (strpos($line, '=') !== false) {
                list($key, $value) = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value, '"');
                putenv("$key=$value");
                $_ENV[$key] = $value;
            }
        }
    }
    
    // Database connection
    $host = getenv('DB_HOST') ?: 'localhost';
    $dbname = getenv('DB_NAME') ?: 'uict_library';
    $user = getenv('DB_USER') ?: 'root';
    $pass = getenv('DB_PASSWORD') ?: '';
    
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Search FAQ
    $foundAnswer = null;
    $foundCategory = null;
    
    // Strategy 1: Direct LIKE match
    $stmt = $pdo->prepare("SELECT answer, category FROM faqs WHERE question LIKE ? AND is_active = 1 LIMIT 1");
    $stmt->execute(['%' . $question . '%']);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        $foundAnswer = $result['answer'];
        $foundCategory = $result['category'];
    }
    
    // Strategy 2: Keyword matching
    if (!$foundAnswer) {
        $keywords = preg_replace('/\b(how|what|where|when|why|can|do|is|are|the|a|an|to|for|of|with|on|at|from|by|in|that|this|these|those|your|my|our|their|you|i|we|they|he|she|it|me|us|them|him|her|good|morning|hello|hi|hey)\b/i', '', $question);
        $keywords = preg_replace('/[^a-zA-Z0-9\s]/', '', $keywords);
        $keywordArray = array_filter(explode(' ', $keywords));
        
        foreach ($keywordArray as $keyword) {
            if (strlen($keyword) < 3) continue;
            $stmt = $pdo->prepare("SELECT answer, category FROM faqs WHERE (question LIKE ? OR keywords LIKE ?) AND is_active = 1 LIMIT 1");
            $searchTerm = '%' . $keyword . '%';
            $stmt->execute([$searchTerm, $searchTerm]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($result) {
                $foundAnswer = $result['answer'];
                $foundCategory = $result['category'];
                break;
            }
        }
    }
    
    if ($foundAnswer) {
        // Found in FAQ database
        $response = [
            'answer' => $foundAnswer,
            'source' => 'faq_database',
            'confidence' => 0.85,
            'category' => $foundCategory
        ];
    } else {
        // Try AI Services in order: Groq -> Gemini -> Fallback
        $aiAnswer = null;
        $aiSource = null;
        
        // 1. Try Groq first (free, fast, 30 req/min)
        $groqClassPath = __DIR__ . '/../classes/GroqAPI.php';
        if (file_exists($groqClassPath)) {
            require_once $groqClassPath;
            if (class_exists('GroqAPI')) {
                try {
                    $groq = new GroqAPI();
                    $aiAnswer = $groq->generateResponse($question);
                    if ($aiAnswer) {
                        $aiSource = 'ai_groq';
                    }
                } catch (Exception $e) {
                    error_log("Groq error: " . $e->getMessage());
                }
            }
        }
        
        // 2. If Groq fails, try Gemini
        if (!$aiAnswer) {
            $geminiClassPath = __DIR__ . '/../classes/GeminiAPI.php';
            if (file_exists($geminiClassPath)) {
                require_once $geminiClassPath;
                if (class_exists('GeminiAPI')) {
                    try {
                        $gemini = new GeminiAPI();
                        $aiAnswer = $gemini->generateResponse($question);
                        if ($aiAnswer && strpos($aiAnswer, 'temporary communication lag') === false && 
                            strpos($aiAnswer, 'offline demonstration') === false &&
                            strpos($aiAnswer, 'high demand') === false) {
                            $aiSource = 'ai_gemini';
                        }
                    } catch (Exception $e) {
                        error_log("Gemini error: " . $e->getMessage());
                    }
                }
            }
        }
        
        if ($aiAnswer && $aiSource) {
            $response = [
                'answer' => $aiAnswer,
                'source' => $aiSource,
                'confidence' => 0.50
            ];
        } else {
            // Ultimate fallback with contact info
            $phone = getenv('CONTACT_PHONE') ?: '+256-414-220499';
            $email = getenv('CONTACT_EMAIL') ?: 'library@uict.ac.ug';
            $response = [
                'answer' => "I don't have an answer for: \"{$question}\".\n\nPlease try:\n• Visit the library reference desk\n• Call: {$phone}\n• Email: {$email}",
                'source' => 'fallback',
                'confidence' => 0
            ];
        }
    }
    
    echo json_encode($response);
    
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    echo json_encode([
        'answer' => "I'm having trouble connecting to the database. Please try again later.",
        'source' => 'fallback',
        'confidence' => 0
    ]);
} catch (Exception $e) {
    error_log("Server error: " . $e->getMessage());
    echo json_encode([
        'answer' => "I'm having some technical difficulties. Please try again later.",
        'source' => 'fallback',
        'confidence' => 0
    ]);
}
?>