<?php
/**
 * ResponseCache.php - Simple File-Based Query Caching Mechanism
 * Accelerates page load and speeds up response times by caching frequently matched inquiries.
 */

class ResponseCache {
    private $cacheDir;
    private $expirySeconds;

    public function __construct($expirySeconds = 3600) {
        $this->cacheDir = dirname(__DIR__) . '/cache';
        $this->expirySeconds = $expirySeconds;

        if (!file_exists($this->cacheDir)) {
            mkdir($this->cacheDir, 0777, true);
        }
    }

    /**
     * Fetch value from cache
     */
    public function get($key) {
        $cacheFile = $this->getCacheFilePath($key);

        if (!file_exists($cacheFile)) {
            return null;
        }

        // Check if cached file has expired
        if (time() - filemtime($cacheFile) > $this->expirySeconds) {
            unlink($cacheFile);
            return null;
        }

        $content = file_get_contents($cacheFile);
        return $content ? json_decode($content, true) : null;
    }

    /**
     * Store key-value payload in cache
     */
    public function set($key, $data) {
        $cacheFile = $this->getCacheFilePath($key);
        return file_put_contents($cacheFile, json_encode($data)) !== false;
    }

    /**
     * Purge cache files
     */
    public function clear() {
        if (!file_exists($this->cacheDir)) return;
        $files = glob($this->cacheDir . '/*');
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }

    private function getCacheFilePath($key) {
        // Hash query key to prevent file name injection errors
        return $this->cacheDir . '/' . md5(trim(strtolower($key))) . '.json';
    }
}
