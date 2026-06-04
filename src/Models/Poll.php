<?php
namespace App\Models;

use App\Database;

/**
 * Poll Module Model
 */
class Poll {
    
    /**
     * Create a new poll in a conversation
     */
    public static function create($conversationId, $question, $creatorId, $options = [], $isAnonymous = 0) {
        $db = Database::getInstance();
        $db->beginTransaction();
        try {
            $pollId = $db->insert('polls', [
                'conversation_id' => $conversationId,
                'question' => $question,
                'created_by' => $creatorId,
                'is_anonymous' => $isAnonymous
            ]);

            foreach ($options as $optionText) {
                if (trim($optionText) !== '') {
                    $db->insert('poll_options', [
                        'poll_id' => $pollId,
                        'option_text' => trim($optionText)
                    ]);
                }
            }

            // Create a pseudo-message in the conversation referencing the poll so it shows up in chat!
            $creatorName = $db->fetch("SELECT name FROM users WHERE id = :id", ['id' => $creatorId])['name'];
            Message::send(
                $conversationId,
                $creatorId,
                "📊 POLL: $question\n(Open the conversation to cast your vote)"
            );

            $db->commit();
            return $pollId;
        } catch (\Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * Cast vote on a poll option (single option choice)
     */
    public static function vote($pollId, $optionId, $userId) {
        $db = Database::getInstance();
        
        // Find all option IDs for this poll
        $options = $db->fetchAll("SELECT id FROM poll_options WHERE poll_id = :pid", ['pid' => $pollId]);
        $optionIds = array_column($options, 'id');
        
        if (empty($optionIds) || !in_array($optionId, $optionIds)) {
            return false;
        }

        $db->beginTransaction();
        try {
            // Remove any previous vote by this user on options in this poll
            $idList = implode(',', $optionIds);
            $db->query("DELETE FROM poll_votes WHERE user_id = :uid AND poll_option_id IN ($idList)", ['uid' => $userId]);

            // Insert new vote
            $db->insert('poll_votes', [
                'poll_option_id' => $optionId,
                'user_id' => $userId
            ]);

            $db->commit();
            return true;
        } catch (\Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * Get active polls for a conversation with option aggregates
     */
    public static function getConversationPolls($conversationId, $userId) {
        $db = Database::getInstance();
        
        $polls = $db->fetchAll("
            SELECT p.*, u.name AS creator_name
            FROM polls p
            JOIN users u ON p.created_by = u.id
            WHERE p.conversation_id = :cid
            ORDER BY p.id DESC
        ", ['cid' => $conversationId]);

        foreach ($polls as &$poll) {
            $options = $db->fetchAll("
                SELECT po.id, po.option_text,
                       (SELECT COUNT(*) FROM poll_votes pv WHERE pv.poll_option_id = po.id) AS vote_count,
                       (SELECT COUNT(*) FROM poll_votes pv_my WHERE pv_my.poll_option_id = po.id AND pv_my.user_id = :uid) AS voted_by_me
                FROM poll_options po
                WHERE po.poll_id = :pid
            ", ['pid' => $poll['id'], 'uid' => $userId]);

            // Add user list if NOT anonymous
            if ($poll['is_anonymous'] == 0) {
                foreach ($options as &$opt) {
                    $voters = $db->fetchAll("
                        SELECT u.id, u.name, u.profile_photo 
                        FROM poll_votes pv
                        JOIN users u ON pv.user_id = u.id
                        WHERE pv.poll_option_id = :poid
                    ", ['poid' => $opt['id']]);
                    $opt['voters'] = $voters;
                }
            } else {
                foreach ($options as &$opt) {
                    $opt['voters'] = [];
                }
            }

            $poll['options'] = $options;
        }

        return $polls;
    }
}
