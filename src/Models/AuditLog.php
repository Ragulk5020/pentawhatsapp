<?php
namespace App\Models;

use App\Database;

/**
 * System Audit Log Model
 */
class AuditLog {
    
    /**
     * Retrieve system audit logs (Admin only)
     */
    public static function getLogs($limit = 150) {
        $db = Database::getInstance();
        $sql = "
            SELECT al.*, u.name AS user_name, u.employee_id, u.email
            FROM audit_logs al
            LEFT JOIN users u ON al.user_id = u.id
            ORDER BY al.timestamp DESC, al.id DESC
            LIMIT :limit
        ";
        return $db->fetchAll($sql, ['limit' => $limit]);
    }
}
