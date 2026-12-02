<?php
/**
 * GroqAPI.php - Free, Fast AI Integration with Groq
 * Uses Groq's free tier with 30 requests/minute limit
 */

class GroqAPI {
    private $apiKey;
    private $model;
    
    public function __construct() {
        // Try to get API key from environment
        $this->apiKey = getenv('GROQ_API_KEY') ?: '';
        
        // If not in environment, try to read from .env file directly
        if (empty($this->apiKey)) {
            $envFile = __DIR__ . '/../.env';
            if (file_exists($envFile)) {
                $lines = file($envFile);
                foreach ($lines as $line) {
                    if (strpos($line, 'GROQ_API_KEY=') === 0) {
                        $this->apiKey = trim(substr($line, strlen('GROQ_API_KEY=')));
                        $this->apiKey = trim($this->apiKey, '"');
                        break;
                    }
                }
            }
        }
        
        $this->model = getenv('GROQ_MODEL') ?: 'llama-3.3-70b-versatile';
    }
    
    public function generateResponse($question) {
        if (empty($this->apiKey)) {
            error_log("Groq API Key is empty");
            return null;
        }
        
        $url = "https://api.groq.com/openai/v1/chat/completions";
        
        $systemPrompt = "You are the UICT Library Assistant. Provide accurate, concise, and friendly answers to university library questions. " .
                        "Keep responses brief (2-3 sentences when possible). " .
                        "If you don't know the answer, suggest contacting the library reference desk at +256-414-220499 or library@uict.ac.ug.";
        
        $payload = [
            'model' => $this->model,
            'messages' => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $question]
            ],
            'temperature' => 0.7,
            'max_tokens' => 300,
            'top_p' => 0.9
        ];
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->apiKey
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($response === false || $httpCode !== 200) {
            error_log("Groq API Error: HTTP {$httpCode}, Error: {$error}");
            if ($response) {
                error_log("Groq Response: " . substr($response, 0, 500));
            }
            return null;
        }
        
        $data = json_decode($response, true);
        
        if (isset($data['choices'][0]['message']['content'])) {
            return trim($data['choices'][0]['message']['content']);
        }
        
        error_log("Groq API Unexpected Response: " . json_encode($data));
        return null;
    }
}