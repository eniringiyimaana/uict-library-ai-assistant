<?php
/**
 * UserAuth.php - Authentication & Authorization Manager
 * Coordinates secure session verification, passwords hashing, login lookups, and session tokens.
 */

class UserAuth {
    private $db;

    public function __construct($dbConnection) {
        $this->db = $dbConnection;
    }

    /**
     * Authenticate Admin or Staff Credential
     * Returns associative array containing user info if valid, otherwise false.
     */
    public function login($username, $password) {
        if (!$this->db) return false;

        $stmt = $this->db->prepare("SELECT * FROM users WHERE username = :username AND is_active = 1");
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            // Update last login
            $update = $this->db->prepare("UPDATE users SET last_login = CURRENT_TIMESTAMP WHERE id = :id");
            $update->execute(['id' => $user['id']]);

            // Save user details to secure session variables
            $_SESSION['uict_admin_id'] = $user['id'];
            $_SESSION['uict_username'] = $user['username'];
            $_SESSION['uict_role'] = $user['role'];
            $_SESSION['uict_last_activity'] = time();

            // Clear password hash before returning user info
            unset($user['password_hash']);
            return $user;
        }

        return false;
    }

    /**
     * Check if user is authenticated
     */
    public static function isAuthenticated() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['uict_admin_id']) || !isset($_SESSION['uict_username'])) {
            return false;
        }

        // 30 minute session inactivity timeout
        $timeout = 1800; // 30 mins
        if (isset($_SESSION['uict_last_activity']) && (time() - $_SESSION['uict_last_activity'] > $timeout)) {
            self::logout();
            return false;
        }

        $_SESSION['uict_last_activity'] = time(); // Refresh activity
        return true;
    }

    /**
     * Check if authenticated user has Admin permissions
     */
    public static function isAdmin() {
        return self::isAuthenticated() && isset($_SESSION['uict_role']) && $_SESSION['uict_role'] === 'admin';
    }

    /**
     * Log out current administrative session
     */
    public static function logout() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION = [];

        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }

        session_destroy();
    }
}
