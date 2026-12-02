<?php
/**
 * settings.php - System Settings API
 * Reads and writes settings from the environment/.env configuration file.
 */

require_once dirname(__DIR__) . '/config/config.php';

// Check authentication
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized. Please login.']);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];
$env_path = ROOT_PATH . '/.env';

// Helper to write environment variables
function write_env($path, $new_settings) {
    $existing = [];
    if (file_exists($path)) {
        $lines = file($path, FILE_IGNORE_NEW_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line) || strpos($line, '#') === 0) {
                $existing[] = $line;
                continue;
            }
            if (strpos($line, '=') !== false) {
                list($key, $val) = explode('=', $line, 2);
                $key = trim($key);
                if (array_key_exists($key, $new_settings)) {
                    $existing[] = "{$key}=\"{$new_settings[$key]}\"";
                    unset($new_settings[$key]);
                } else {
                    $existing[] = $line;
                }
            } else {
                $existing[] = $line;
            }
        }
    }
    foreach ($new_settings as $key => $val) {
        $existing[] = "{$key}=\"{$val}\"";
    }
    return file_put_contents($path, implode("\n", $existing) . "\n") !== false;
}

switch ($method) {
    case 'GET':
        $hasApiKey = !empty(getenv('GEMINI_API_KEY'));
        
        $settings = [
            'confidenceThreshold' => (float)(getenv('CONFIDENCE_THRESHOLD') ?: 0.35),
            'apiModel' => getenv('GEMINI_MODEL') ?: 'gemini-2.0-flash',
            'rateLimitMinutes' => (int)(getenv('RATE_LIMIT_MINUTES') ?: 10),
            'contactPhone' => getenv('CONTACT_PHONE') ?: '+256-414-220499',
            'contactEmail' => getenv('CONTACT_EMAIL') ?: 'library@uict.ac.ug',
            'hasApiKey' => $hasApiKey
        ];
        
        http_response_code(200);
        echo json_encode($settings);
        break;

    case 'POST':
        $input = json_decode(file_get_contents("php://input"), true);
        
        $confidenceThreshold = isset($input['confidenceThreshold']) ? (float)$input['confidenceThreshold'] : 0.35;
        $apiModel = isset($input['apiModel']) ? trim($input['apiModel']) : 'gemini-2.0-flash';
        $rateLimitMinutes = isset($input['rateLimitMinutes']) ? (int)$input['rateLimitMinutes'] : 10;
        $contactPhone = isset($input['contactPhone']) ? trim($input['contactPhone']) : '+256-414-220499';
        $contactEmail = isset($input['contactEmail']) ? trim($input['contactEmail']) : 'library@uict.ac.ug';

        $updates = [
            'CONFIDENCE_THRESHOLD' => $confidenceThreshold,
            'GEMINI_MODEL' => $apiModel,
            'RATE_LIMIT_MINUTES' => $rateLimitMinutes,
            'CONTACT_PHONE' => $contactPhone,
            'CONTACT_EMAIL' => $contactEmail
        ];

        $success = write_env($env_path, $updates);

        if ($success) {
            foreach ($updates as $k => $v) {
                putenv("{$k}={$v}");
                $_ENV[$k] = $v;
            }
            http_response_code(200);
            echo json_encode(['success' => true, 'message' => 'Settings saved successfully.']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to write settings. Check file permissions.']);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method Not Allowed']);
        break;
}
?>