<?php
/**
 * GeminiAPI.php - Google Gemini Integration Class
 * Updated for PHP 8.5 compatibility
 */

class GeminiAPI {
    private $apiKey;
    private $model;
    private $systemPrompt;

    public function __construct() {
        $this->apiKey = getenv('GEMINI_API_KEY') ?: '';
        $this->model = getenv('GEMINI_MODEL') ?: 'gemini-2.0-flash';
        
        $phone = getenv('CONTACT_PHONE') ?: '+256-414-220499';
        $email = getenv('CONTACT_EMAIL') ?: 'library@uict.ac.ug';

        $this->systemPrompt = "You are the UICT Library Assistant. Provide highly accurate, concise, and friendly answers to Uganda Institute of Information and Communications Technology (UICT) university library questions. " .
                             "If you do not know the answer or lack catalog info, suggest the user contacts the library reference desk at {$phone} or email {$email}. " .
                             "Always refer to standard UICT Library policies if applicable (e.g. undergraduate students can borrow 5 books for 14 days, postgraduates 10 books, UGX 500 per day fine for late returns). " .
                             "Be polite and academic. Format response using simple clean paragraphs or bullet points.";
    }

    public function generateResponse($question) {
        // If no API key, return fallback
        if (empty($this->apiKey) || $this->apiKey === 'your-api-key-here') {
            return $this->getMockAIServiceFallback($question);
        }

        $apiUrl = "https://generativelanguage.googleapis.com/v1beta/models/" . $this->model . ":generateContent?key=" . $this->apiKey;

        $payload = [
            "contents" => [
                [
                    "parts" => [
                        ["text" => $question]
                    ]
                ]
            ],
            "systemInstruction" => [
                "parts" => [
                    ["text" => $this->systemPrompt]
                ]
            ],
            "generationConfig" => [
                "temperature" => 0.7,
                "maxOutputTokens" => 500,
                "topP" => 0.9
            ]
        ];

        $jsonData = json_encode($payload);

        $ch = curl_init($apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'User-Agent: aistudio-build-php'
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 8);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Disable SSL verification for local dev

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        
        // No need for curl_close() - it's automatically closed when $ch is destroyed
        // This removes the deprecated warning

        if ($response === false || $httpCode !== 200) {
            error_log("Gemini API Error: HTTP {$httpCode}. Curl error: {$curlError}");
            
            // Check if it's a quota error (429)
            if ($httpCode === 429) {
                return "I'm currently experiencing high demand. Please try again later, or contact the library reference desk at +256-414-220499 for immediate assistance.";
            }
            
            return $this->getManualFallbackMessage();
        }

        $result = json_decode($response, true);
        
        if (isset($result['candidates'][0]['content']['parts'][0]['text'])) {
            return trim($result['candidates'][0]['content']['parts'][0]['text']);
        }

        // Check for error response
        if (isset($result['error']['message'])) {
            error_log("Gemini API Error: " . $result['error']['message']);
            if ($result['error']['code'] === 429) {
                return "I'm currently experiencing high demand. Please try again later, or contact the library reference desk at +256-414-220499 for immediate assistance.";
            }
            return "I'm having trouble connecting to my knowledge base. Please contact the library reference desk at +256-414-220499 for assistance.";
        }

        error_log("Gemini API Unexpected Response Schema: " . json_encode($result));
        return $this->getManualFallbackMessage();
    }

    private function getMockAIServiceFallback($query) {
        $phone = getenv('CONTACT_PHONE') ?: '+256-414-220499';
        $email = getenv('CONTACT_EMAIL') ?: 'library@uict.ac.ug';
        return "Thank you for asking about UICT Library! The library is located on the main campus next to the Administration Block. We have over 50 computer terminals and provide e-library access off-campus. For your specific question: \"{$query}\", please contact the reference desk directly at {$phone} or email {$email} as our automated AI system is currently operating in offline mode.";
    }

    private function getManualFallbackMessage() {
        $phone = getenv('CONTACT_PHONE') ?: '+256-414-220499';
        $email = getenv('CONTACT_EMAIL') ?: 'library@uict.ac.ug';
        return "I'm having trouble connecting to my AI services. Please consult the ground floor reference desk in person, dial {$phone}, or send an email to {$email} for immediate support.";
    }
}