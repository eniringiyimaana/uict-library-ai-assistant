<?php
echo "=== UICT Library System Test ===\n\n";

// 1. Check PHP version
echo "PHP Version: " . phpversion() . "\n";

// 2. Check extensions
$extensions = ['pdo_mysql', 'curl', 'json'];
foreach ($extensions as $ext) {
    echo extension_loaded($ext) ? "✅ $ext loaded\n" : "❌ $ext NOT loaded\n";
}

// 3. Check .env file
echo file_exists('.env') ? "✅ .env file exists\n" : "❌ .env file missing\n";

// 4. Test database
try {
    require_once 'config/config.php';
    $db = new Database();
    $conn = $db->getConnection();
    echo $conn ? "✅ Database connected\n" : "❌ Database failed\n";
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
}

// 5. Check Gemini API key
$apiKey = getenv('GEMINI_API_KEY');
echo $apiKey ? "✅ Gemini API key configured\n" : "❌ Gemini API key missing\n";

// 6. Check cache directory
$cacheDir = __DIR__ . '/cache';
if (!is_dir($cacheDir)) {
    mkdir($cacheDir, 0777, true);
}
echo is_dir($cacheDir) && is_writable($cacheDir) ? "✅ Cache directory ready\n" : "❌ Cache directory issue\n";

echo "\n=== System Ready! ===\n";
echo "To run the accuracy test: php tests/test.php\n";
echo "To run web test: http://localhost:8000/tests/web_test.php\n";
?>