<?php
namespace App\Models;

use App\Database;

/**
 * Message Model
 */
class Message {
    
    /**
     * Get messages for a specific conversation
     */
    public static function getConversationMessages($conversationId, $userId) {
        $db = Database::getInstance();
        $sql = "
            SELECT m.*, u.name AS sender_name, u.profile_photo AS sender_photo, u.status AS sender_status,
                   reply.message_text AS reply_text, reply_sender.name AS reply_sender_name,
                   (SELECT GROUP_CONCAT(CONCAT(m_r.user_id, ':', m_r.reaction) SEPARATOR ',') 
                    FROM message_reactions m_r WHERE m_r.message_id = m.id) AS reactions_summary,
                   (SELECT COUNT(*) FROM message_stars ms WHERE ms.message_id = m.id AND ms.user_id = :user_id1) AS is_starred,
                   att.id AS attachment_id, att.file_name, att.file_path, att.file_type, att.file_size
            FROM messages m
            JOIN users u ON m.sender_id = u.id
            LEFT JOIN messages reply ON m.reply_to_message_id = reply.id
            LEFT JOIN users reply_sender ON reply.sender_id = reply_sender.id
            LEFT JOIN attachments att ON m.id = att.message_id
            WHERE m.conversation_id = :conversation_id
            ORDER BY m.id ASC
        ";
        
        return $db->fetchAll($sql, [
            'conversation_id' => $conversationId,
            'user_id1' => $userId
        ]);
    }

    /**
     * Send a message
     */
    public static function send($conversationId, $senderId, $messageText, $replyToId = null, $attachments = []) {
        $db = Database::getInstance();
        $db->beginTransaction();
        try {
            // 1. Insert message
            $messageId = $db->insert('messages', [
                'conversation_id' => $conversationId,
                'sender_id' => $senderId,
                'message_text' => $messageText,
                'reply_to_message_id' => $replyToId,
                'is_edited' => 0,
                'is_deleted_everyone' => 0
            ]);

            // 2. Insert attachments if any
            if (!empty($attachments)) {
                $db->insert('attachments', [
                    'message_id' => $messageId,
                    'file_name' => $attachments['file_name'],
                    'file_path' => $attachments['file_path'],
                    'file_type' => $attachments['file_type'],
                    'file_size' => $attachments['file_size']
                ]);
            }

            // 3. Mark message as delivered to conversation members
            $members = Conversation::getMembers($conversationId);
            foreach ($members as $member) {
                if ($member['id'] != $senderId) {
                    $db->insert('message_reads', [
                        'message_id' => $messageId,
                        'user_id' => $member['id'],
                        'delivered_at' => date('Y-m-d H:i:s'),
                        'read_at' => null
                    ]);

                    // Add a notification entry for the recipient
                    $snippet = $messageText ?: ($attachments['file_name'] ?? 'Sent an attachment');
                    $senderName = $db->fetch("SELECT name FROM users WHERE id = :id", ['id' => $senderId])['name'];
                    
                    $db->insert('notifications', [
                        'user_id' => $member['id'],
                        'type' => 'message',
                        'related_id' => $messageId,
                        'message' => "$senderName: $snippet"
                    ]);
                }
            }

            $db->commit();
            return $messageId;
        } catch (\Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * Mark all incoming messages in conversation as read for a user
     */
    public static function markConversationAsRead($conversationId, $userId) {
        $db = Database::getInstance();
        $sql = "
            UPDATE message_reads mr
            JOIN messages m ON mr.message_id = m.id
            SET mr.read_at = CURRENT_TIMESTAMP
            WHERE m.conversation_id = :cid 
              AND mr.user_id = :uid 
              AND mr.read_at IS NULL
        ";
        return $db->query($sql, ['cid' => $conversationId, 'uid' => $userId]);
    }

    /**
     * Toggle starred message
     */
    public static function toggleStar($messageId, $userId) {
        $db = Database::getInstance();
        $starred = $db->fetch("
            SELECT COUNT(*) AS total 
            FROM message_stars 
            WHERE message_id = :mid AND user_id = :uid
        ", ['mid' => $messageId, 'uid' => $userId]);

        if ($starred['total'] > 0) {
            $db->delete('message_stars', 'message_id = :mid AND user_id = :uid', ['mid' => $messageId, 'uid' => $userId]);
            return false; // Unstarred
        } else {
            $db->insert('message_stars', ['message_id' => $messageId, 'user_id' => $userId]);
            return true; // Starred
        }
    }

    /**
     * Edit message
     */
    public static function edit($messageId, $senderId, $newText) {
        $db = Database::getInstance();
        
        // Confirm sender owns the message
        $msg = $db->fetch("SELECT sender_id FROM messages WHERE id = :id", ['id' => $messageId]);
        if (!$msg || $msg['sender_id'] != $senderId) {
            return false;
        }

        return $db->update('messages', [
            'message_text' => $newText,
            'is_edited' => 1
        ], 'id = :id', ['id' => $messageId]);
    }

    /**
     * Delete message for everyone
     */
    public static function deleteForEveryone($messageId, $senderId) {
        $db = Database::getInstance();
        
        $msg = $db->fetch("SELECT sender_id FROM messages WHERE id = :id", ['id' => $messageId]);
        if (!$msg || $msg['sender_id'] != $senderId) {
            return false;
        }

        return $db->update('messages', [
            'message_text' => null,
            'is_deleted_everyone' => 1
        ], 'id = :id', ['id' => $messageId]);
    }

    /**
     * React to a message
     */
    public static function react($messageId, $userId, $reaction) {
        $db = Database::getInstance();
        
        // Remove reaction if already exists, else insert or update
        $existing = $db->fetch("
            SELECT id, reaction FROM message_reactions 
            WHERE message_id = :mid AND user_id = :uid
        ", ['mid' => $messageId, 'uid' => $userId]);

        if ($existing) {
            if ($existing['reaction'] === $reaction) {
                // Toggle off if same reaction clicked
                $db->delete('message_reactions', 'id = :id', ['id' => $existing['id']]);
                return 'removed';
            } else {
                // Update to new reaction
                $db->update('message_reactions', ['reaction' => $reaction], 'id = :id', ['id' => $existing['id']]);
                return 'updated';
            }
        } else {
            $db->insert('message_reactions', [
                'message_id' => $messageId,
                'user_id' => $userId,
                'reaction' => $reaction
            ]);
            return 'added';
        }
    }
}
