<?php
namespace App\Models;

use App\Database;

/**
 * Conversation / Chat Model
 */
class Conversation {
    
    /**
     * Get all active chats for a user
     */
    public static function getUserConversations($userId) {
        $db = Database::getInstance();
        $sql = "
            SELECT c.id, c.name, c.is_group, c.group_icon, c.description, c.department_id,
                   (SELECT COUNT(*) FROM messages m_unread 
                    LEFT JOIN message_reads mr ON m_unread.id = mr.message_id AND mr.user_id = :user_id1
                    WHERE m_unread.conversation_id = c.id AND m_unread.sender_id != :user_id2 AND mr.read_at IS NULL) AS unread_count,
                   last_msg.message_text AS last_message_text,
                   last_msg.created_at AS last_message_time,
                   last_msg.sender_id AS last_message_sender_id,
                   sender.name AS last_message_sender_name,
                   other_u.id AS other_user_id,
                   other_u.name AS other_user_name,
                   other_u.profile_photo AS other_user_photo,
                   other_u.status AS other_user_status
            FROM conversations c
            JOIN conversation_members cm ON c.id = cm.conversation_id AND cm.user_id = :user_id
            LEFT JOIN conversation_members cm_other ON c.id = cm_other.conversation_id AND cm_other.user_id != :user_id_other AND c.is_group = 0
            LEFT JOIN users other_u ON cm_other.user_id = other_u.id
            LEFT JOIN (
                SELECT m1.*
                FROM messages m1
                INNER JOIN (
                    SELECT conversation_id, MAX(id) as max_id
                    FROM messages
                    GROUP BY conversation_id
                ) m2 ON m1.id = m2.max_id
            ) last_msg ON c.id = last_msg.conversation_id
            LEFT JOIN users sender ON last_msg.sender_id = sender.id
            ORDER BY COALESCE(last_msg.created_at, c.created_at) DESC
        ";
        
        return $db->fetchAll($sql, [
            'user_id' => $userId,
            'user_id1' => $userId,
            'user_id2' => $userId,
            'user_id_other' => $userId
        ]);
    }

    /**
     * Get or create direct 1-to-1 conversation between two users
     */
    public static function getOrCreateDirect($user1, $user2) {
        $db = Database::getInstance();
        
        // Find existing 1-to-1 chat containing both users
        $sql = "
            SELECT c.id
            FROM conversations c
            JOIN conversation_members cm1 ON c.id = cm1.conversation_id AND cm1.user_id = :u1
            JOIN conversation_members cm2 ON c.id = cm2.conversation_id AND cm2.user_id = :u2
            WHERE c.is_group = 0
            LIMIT 1
        ";
        
        $convo = $db->fetch($sql, ['u1' => $user1, 'u2' => $user2]);
        if ($convo) {
            return $convo['id'];
        }

        // Create new direct conversation
        $db->beginTransaction();
        try {
            $convoId = $db->insert('conversations', [
                'name' => null,
                'is_group' => 0,
                'created_by' => $user1
            ]);

            $db->insert('conversation_members', ['conversation_id' => $convoId, 'user_id' => $user1, 'is_admin' => 1]);
            $db->insert('conversation_members', ['conversation_id' => $convoId, 'user_id' => $user2, 'is_admin' => 0]);

            $db->commit();
            return $convoId;
        } catch (\Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * Create group conversation
     */
    public static function createGroup($name, $description, $creatorId, $memberIds, $departmentId = null, $groupIcon = null) {
        $db = Database::getInstance();
        $db->beginTransaction();
        try {
            $convoId = $db->insert('conversations', [
                'name' => $name,
                'is_group' => 1,
                'created_by' => $creatorId,
                'description' => $description,
                'department_id' => $departmentId,
                'group_icon' => $groupIcon
            ]);

            // Add creator as Admin
            $db->insert('conversation_members', [
                'conversation_id' => $convoId,
                'user_id' => $creatorId,
                'is_admin' => 1
            ]);

            // Add remaining members
            foreach ($memberIds as $memberId) {
                if ($memberId != $creatorId) {
                    $db->insert('conversation_members', [
                        'conversation_id' => $convoId,
                        'user_id' => $memberId,
                        'is_admin' => 0
                    ]);
                }
            }

            $db->commit();
            return $convoId;
        } catch (\Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * Get details of conversation
     */
    public static function getDetails($conversationId) {
        $db = Database::getInstance();
        return $db->fetch("SELECT * FROM conversations WHERE id = :id", ['id' => $conversationId]);
    }

    /**
     * Get list of members in conversation
     */
    public static function getMembers($conversationId) {
        $db = Database::getInstance();
        $sql = "
            SELECT u.id, u.employee_id, u.name, u.email, u.status, u.designation, u.profile_photo, cm.is_admin
            FROM users u
            JOIN conversation_members cm ON u.id = cm.user_id
            WHERE cm.conversation_id = :id
            ORDER BY cm.is_admin DESC, u.name ASC
        ";
        return $db->fetchAll($sql, ['id' => $conversationId]);
    }

    /**
     * Check if user is a member of the conversation
     */
    public static function isMember($conversationId, $userId) {
        $db = Database::getInstance();
        $count = $db->fetch("
            SELECT COUNT(*) AS total 
            FROM conversation_members 
            WHERE conversation_id = :cid AND user_id = :uid
        ", ['cid' => $conversationId, 'uid' => $userId]);
        return $count['total'] > 0;
    }

    /**
     * Check if user is group admin
     */
    public static function isAdmin($conversationId, $userId) {
        $db = Database::getInstance();
        $member = $db->fetch("
            SELECT is_admin 
            FROM conversation_members 
            WHERE conversation_id = :cid AND user_id = :uid
        ", ['cid' => $conversationId, 'uid' => $userId]);
        return $member && $member['is_admin'] == 1;
    }

    /**
     * Add member to a group
     */
    public static function addMember($conversationId, $userId, $isAdmin = 0) {
        $db = Database::getInstance();
        return $db->insert('conversation_members', [
            'conversation_id' => $conversationId,
            'user_id' => $userId,
            'is_admin' => $isAdmin
        ]);
    }

    /**
     * Remove member from group
     */
    public static function removeMember($conversationId, $userId) {
        $db = Database::getInstance();
        return $db->delete('conversation_members', 'conversation_id = :cid AND user_id = :uid', ['cid' => $conversationId, 'uid' => $userId]);
    }
}
