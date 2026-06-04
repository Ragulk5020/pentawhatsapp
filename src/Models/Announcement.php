<?php
namespace App\Models;

use App\Database;

/**
 * Corporate Announcements Model
 */
class Announcement {
    
    /**
     * Create announcement
     */
    public static function create($title, $content, $creatorId, $type, $departmentId = null, $isPinned = 0, $expiresAt = null) {
        $db = Database::getInstance();
        $db->beginTransaction();
        try {
            $announcementId = $db->insert('announcements', [
                'title' => $title,
                'content' => $content,
                'created_by' => $creatorId,
                'type' => $type,
                'department_id' => $departmentId,
                'is_pinned' => $isPinned,
                'expires_at' => $expiresAt
            ]);

            // Notify appropriate employees
            $sql = "SELECT id FROM users WHERE is_active = 1";
            $params = [];
            if ($type === 'department' && $departmentId !== null) {
                $sql .= " AND department_id = :dept_id";
                $params['dept_id'] = $departmentId;
            }

            $users = $db->fetchAll($sql, $params);
            foreach ($users as $u) {
                if ($u['id'] != $creatorId) {
                    $db->insert('notifications', [
                        'user_id' => $u['id'],
                        'type' => 'announcement',
                        'related_id' => $announcementId,
                        'message' => "📢 New Announcement: $title"
                    ]);
                }
            }

            $db->commit();
            return $announcementId;
        } catch (\Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * Get announcements visible to user
     */
    public static function getUserAnnouncements($userId) {
        $db = Database::getInstance();
        
        // Fetch user department
        $user = $db->fetch("SELECT department_id FROM users WHERE id = :id", ['id' => $userId]);
        $deptId = $user ? $user['department_id'] : 0;

        $sql = "
            SELECT a.*, u.name AS author_name, u.profile_photo AS author_photo, d.name AS department_name,
                   (SELECT COUNT(*) FROM announcement_views av WHERE av.announcement_id = a.id AND av.user_id = :uid1) AS is_viewed
            FROM announcements a
            JOIN users u ON a.created_by = u.id
            LEFT JOIN departments d ON a.department_id = d.id
            WHERE (a.expires_at IS NULL OR a.expires_at > NOW())
              AND (a.scheduled_at IS NULL OR a.scheduled_at <= NOW())
              AND (a.type = 'company_wide' OR (a.type = 'department' AND a.department_id = :dept_id))
            ORDER BY a.is_pinned DESC, a.created_at DESC
        ";
        
        return $db->fetchAll($sql, [
            'uid1' => $userId,
            'dept_id' => $deptId
        ]);
    }

    /**
     * Mark announcement as viewed
     */
    public static function markAsViewed($announcementId, $userId) {
        $db = Database::getInstance();
        
        $viewed = $db->fetch("
            SELECT COUNT(*) AS total 
            FROM announcement_views 
            WHERE announcement_id = :aid AND user_id = :uid
        ", ['aid' => $announcementId, 'uid' => $userId]);

        if ($viewed['total'] == 0) {
            return $db->insert('announcement_views', [
                'announcement_id' => $announcementId,
                'user_id' => $userId
            ]);
        }
        return true;
    }
}
