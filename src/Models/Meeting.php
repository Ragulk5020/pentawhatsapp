<?php
namespace App\Models;

use App\Database;

/**
 * Meeting Scheduler Model
 */
class Meeting {
    
    /**
     * Schedule a new meeting
     */
    public static function create($title, $description, $date, $time, $creatorId, $participantIds = []) {
        $db = Database::getInstance();
        $db->beginTransaction();
        try {
            $meetingId = $db->insert('meetings', [
                'title' => $title,
                'description' => $description,
                'meeting_date' => $date,
                'meeting_time' => $time,
                'created_by' => $creatorId
            ]);

            // Add creator as accepted participant
            $db->insert('meeting_participants', [
                'meeting_id' => $meetingId,
                'user_id' => $creatorId,
                'status' => 'accepted'
            ]);

            // Add other participants
            foreach ($participantIds as $userId) {
                if ($userId != $creatorId) {
                    $db->insert('meeting_participants', [
                        'meeting_id' => $meetingId,
                        'user_id' => $userId,
                        'status' => 'invited'
                    ]);

                    // Send notification to invitee
                    $schedulerName = $db->fetch("SELECT name FROM users WHERE id = :id", ['id' => $creatorId])['name'];
                    $db->insert('notifications', [
                        'user_id' => $userId,
                        'type' => 'meeting',
                        'related_id' => $meetingId,
                        'message' => "New Meeting Invitation: '$title' by $schedulerName scheduled on $date at $time"
                    ]);
                }
            }

            $db->commit();
            return $meetingId;
        } catch (\Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * Get meetings for user
     */
    public static function getUserMeetings($userId) {
        $db = Database::getInstance();
        $sql = "
            SELECT m.*, u.name AS organizer_name, mp.status AS my_response,
                   (SELECT GROUP_CONCAT(CONCAT(users.name, ' (', mp_sub.status, ')') SEPARATOR ', ') 
                    FROM meeting_participants mp_sub
                    JOIN users ON mp_sub.user_id = users.id 
                    WHERE mp_sub.meeting_id = m.id) AS participants_list
            FROM meetings m
            JOIN users u ON m.created_by = u.id
            JOIN meeting_participants mp ON m.id = mp.meeting_id
            WHERE mp.user_id = :uid
            ORDER BY m.meeting_date ASC, m.meeting_time ASC
        ";
        return $db->fetchAll($sql, ['uid' => $userId]);
    }

    /**
     * Respond to meeting invitation (accept / decline)
     */
    public static function respond($meetingId, $userId, $status) {
        $db = Database::getInstance();
        
        $res = $db->update('meeting_participants', 
            ['status' => $status], 
            'meeting_id = :mid AND user_id = :uid', 
            ['mid' => $meetingId, 'uid' => $userId]
        );

        if ($res && $status === 'accepted') {
            $meeting = $db->fetch("SELECT created_by, title FROM meetings WHERE id = :id", ['id' => $meetingId]);
            if ($meeting && $meeting['created_by'] != $userId) {
                $responderName = $db->fetch("SELECT name FROM users WHERE id = :id", ['id' => $userId])['name'];
                $db->insert('notifications', [
                    'user_id' => $meeting['created_by'],
                    'type' => 'meeting',
                    'related_id' => $meetingId,
                    'message' => "$responderName accepted meeting: " . $meeting['title']
                ]);
            }
        }
        return $res;
    }
}
