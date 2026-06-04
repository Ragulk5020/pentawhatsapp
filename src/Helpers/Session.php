<?php
namespace App\Helpers;

use App\Database;

/**
 * Session, CSRF, and RBAC Helper
 */
class Session {
    
    /**
     * Set a session variable
     */
    public static function set($key, $value) {
        $_SESSION[$key] = $value;
    }

    /**
     * Get a session variable
     */
    public static function get($key, $default = null) {
        return $_SESSION[$key] ?? $default;
    }

    /**
     * Check if key exists in session
     */
    public static function has($key) {
        return isset($_SESSION[$key]);
    }

    /**
     * Remove key from session
     */
    public static function remove($key) {
        if (isset($_SESSION[$key])) {
            unset($_SESSION[$key]);
        }
    }

    /**
     * Destroy current session
     */
    public static function destroy() {
        if (self::has('user_id')) {
            self::logAudit('logout', 'User logged out successfully');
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

    /**
     * Initialize secure session checks (Inactivity timeout)
     */
    public static function checkActivityTimeout() {
        if (self::has('user_id')) {
            $last_activity = self::get('last_activity', 0);
            if (time() - $last_activity > SESSION_EXPIRY_TIME) {
                self::logAudit('session_timeout', 'Session expired due to inactivity');
                self::destroy();
                header('Location: ' . base_url('login?expired=1'));
                exit();
            }
            self::set('last_activity', time());
        }
    }

    /**
     * Generate CSRF Token
     */
    public static function csrfToken() {
        if (!self::has('csrf_token')) {
            self::set('csrf_token', bin2hex(random_bytes(32)));
        }
        return self::get('csrf_token');
    }

    /**
     * Verify CSRF Token
     */
    public static function verifyCsrfToken($token) {
        $storedToken = self::get('csrf_token');
        return ($storedToken && hash_equals($storedToken, (string)$token));
    }

    /**
     * Require authentication
     */
    public static function requireLogin() {
        self::checkActivityTimeout();
        if (!self::has('user_id')) {
            header('Location: ' . base_url('login'));
            exit();
        }
    }

    /**
     * Require specific roles
     */
    public static function requireRole($allowedRoles) {
        self::requireLogin();
        
        if (is_string($allowedRoles)) {
            $allowedRoles = [$allowedRoles];
        }

        $userRole = self::get('user_role');
        if (!in_array($userRole, $allowedRoles)) {
            http_response_code(403);
            if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
                header('Content-Type: application/json');
                echo json_encode(['error' => 'Unauthorized access. Insufficient permissions.']);
            } else {
                die("Unauthorized. You do not have permission to access this resource.");
            }
            exit();
        }
    }

    /**
     * Write to System Audit Log
     */
    public static function logAudit($action, $details = null) {
        $db = Database::getInstance();
        $userId = self::get('user_id');
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;

        $db->insert('audit_logs', [
            'user_id' => $userId,
            'action' => $action,
            'ip_address' => $ip,
            'user_agent' => $userAgent,
            'details' => $details
        ]);
    }
}
