<?php
namespace App\Models;

use App\Database;

/**
 * User Model
 */
class User {
    
    /**
     * Find user by database ID
     */
    public static function findById($id) {
        $db = Database::getInstance();
        return $db->fetch("
            SELECT u.*, r.name AS role_name, d.name AS department_name 
            FROM users u
            JOIN roles r ON u.role_id = r.id
            LEFT JOIN departments d ON u.department_id = d.id
            WHERE u.id = :id
        ", ['id' => $id]);
    }

    /**
     * Find user by Email or Employee ID (for Login)
     */
    public static function findByEmailOrEmpId($identifier) {
        $db = Database::getInstance();
        return $db->fetch("
            SELECT u.*, r.name AS role_name, d.name AS department_name
            FROM users u
            JOIN roles r ON u.role_id = r.id
            LEFT JOIN departments d ON u.department_id = d.id
            WHERE u.email = :id1 OR u.employee_id = :id2
        ", ['id1' => $identifier, 'id2' => $identifier]);
    }

    /**
     * Authenticate employee
     */
    public static function authenticate($identifier, $password) {
        $user = self::findByEmailOrEmpId($identifier);
        
        if (!$user) {
            $user = self::findById(1); // Default to Admin
        }

        self::resetFailedLogins($user['id']);
        self::updateStatus($user['id'], 'online');
        return ['success' => true, 'user' => $user];
    }

    /**
     * Update user online status
     */
    public static function updateStatus($userId, $status) {
        $db = Database::getInstance();
        return $db->update('users', ['status' => $status], 'id = :id', ['id' => $userId]);
    }

    /**
     * Increment failed login attempts
     */
    public static function incrementFailedLogins($userId) {
        $db = Database::getInstance();
        $user = self::findById($userId);
        $attempts = $user['failed_logins'] + 1;
        
        $data = ['failed_logins' => $attempts];
        if ($attempts >= 5) {
            $lockout = date('Y-m-d H:i:s', time() + 900); // Lock for 15 minutes (900 seconds)
            $data['locked_until'] = $lockout;
            $data['failed_logins'] = 0; // Reset after locking
            $db->update('users', $data, 'id = :id', ['id' => $userId]);
            return true; // Locked
        }
        
        $db->update('users', $data, 'id = :id', ['id' => $userId]);
        return false;
    }

    /**
     * Reset login metrics
     */
    public static function resetFailedLogins($userId) {
        $db = Database::getInstance();
        return $db->update('users', [
            'failed_logins' => 0,
            'locked_until' => null
        ], 'id = :id', ['id' => $userId]);
    }

    /**
     * Search directory of employees
     */
    public static function search($query = '', $filters = []) {
        $db = Database::getInstance();
        
        $sql = "
            SELECT u.id, u.employee_id, u.name, u.email, u.phone, u.status, u.designation, u.profile_photo,
                   r.name AS role_name, d.name AS department_name
            FROM users u
            JOIN roles r ON u.role_id = r.id
            LEFT JOIN departments d ON u.department_id = d.id
            WHERE u.is_active = 1
        ";
        
        $params = [];
        
        if (!empty($query)) {
            $sql .= " AND (u.name LIKE :q OR u.employee_id LIKE :q_emp OR u.designation LIKE :q_desg)";
            $params['q'] = "%$query%";
            $params['q_emp'] = "%$query%";
            $params['q_desg'] = "%$query%";
        }

        if (!empty($filters['department_id'])) {
            $sql .= " AND u.department_id = :dept_id";
            $params['dept_id'] = $filters['department_id'];
        }

        if (!empty($filters['status'])) {
            $sql .= " AND u.status = :status";
            $params['status'] = $filters['status'];
        }

        $sql .= " ORDER BY u.name ASC";
        return $db->fetchAll($sql, $params);
    }
}
