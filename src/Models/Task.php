<?php
namespace App\Models;

use App\Database;

/**
 * Task Management Model
 */
class Task {
    
    /**
     * Create a task and assign to employees
     */
    public static function create($title, $description, $priority, $dueDate, $creatorId, $assigneeIds = []) {
        $db = Database::getInstance();
        $db->beginTransaction();
        try {
            $taskId = $db->insert('tasks', [
                'title' => $title,
                'description' => $description,
                'priority' => $priority,
                'due_date' => $dueDate,
                'created_by' => $creatorId,
                'status' => 'pending'
            ]);

            foreach ($assigneeIds as $userId) {
                $db->insert('task_assignments', [
                    'task_id' => $taskId,
                    'user_id' => $userId
                ]);

                // Create system notification for assignee
                $creatorName = $db->fetch("SELECT name FROM users WHERE id = :id", ['id' => $creatorId])['name'];
                $db->insert('notifications', [
                    'user_id' => $userId,
                    'type' => 'task',
                    'related_id' => $taskId,
                    'message' => "New Task Assigned by $creatorName: $title (Due: $dueDate)"
                ]);
            }

            $db->commit();
            return $taskId;
        } catch (\Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * Get tasks list for a user (either assigned or created by them)
     */
    public static function getUserTasks($userId) {
        $db = Database::getInstance();
        $sql = "
            SELECT t.*, u.name AS creator_name,
                   (SELECT GROUP_CONCAT(users.name SEPARATOR ', ') 
                    FROM task_assignments ta 
                    JOIN users ON ta.user_id = users.id 
                    WHERE ta.task_id = t.id) AS assignees_list,
                   (SELECT COUNT(*) FROM task_assignments ta_check WHERE ta_check.task_id = t.id AND ta_check.user_id = :user_id1) AS is_assigned
            FROM tasks t
            JOIN users u ON t.created_by = u.id
            WHERE t.created_by = :user_id2 
               OR t.id IN (SELECT ta.task_id FROM task_assignments ta WHERE ta.user_id = :user_id3)
            ORDER BY t.due_date ASC, t.id DESC
        ";
        
        return $db->fetchAll($sql, [
            'user_id1' => $userId,
            'user_id2' => $userId,
            'user_id3' => $userId
        ]);
    }

    /**
     * Update Task Status
     */
    public static function updateStatus($taskId, $userId, $status) {
        $db = Database::getInstance();
        
        // Authenticate permission: Must be creator or assigned employee
        $assigned = $db->fetch("
            SELECT COUNT(*) AS total 
            FROM task_assignments 
            WHERE task_id = :tid AND user_id = :uid
        ", ['tid' => $taskId, 'uid' => $userId]);

        $task = $db->fetch("SELECT created_by, title FROM tasks WHERE id = :id", ['id' => $taskId]);
        
        if ($task['created_by'] != $userId && $assigned['total'] == 0) {
            return false;
        }

        $res = $db->update('tasks', ['status' => $status], 'id = :id', ['id' => $taskId]);
        if ($res && $status === 'completed' && $task['created_by'] != $userId) {
            // Notify task creator that it is completed
            $completerName = $db->fetch("SELECT name FROM users WHERE id = :id", ['id' => $userId])['name'];
            $db->insert('notifications', [
                'user_id' => $task['created_by'],
                'type' => 'task',
                'related_id' => $taskId,
                'message' => "Task completed by $completerName: " . $task['title']
            ]);
        }
        return $res;
    }

    /**
     * Get system-wide stats for dashboard
     */
    public static function getStats($userId = null, $role = 'Employee') {
        $db = Database::getInstance();
        
        $params = [];
        $whereClause = "";
        
        if ($role !== 'Admin' && $userId !== null) {
            $whereClause = " WHERE created_by = :uid1 OR id IN (SELECT task_id FROM task_assignments WHERE user_id = :uid2)";
            $params['uid1'] = $userId;
            $params['uid2'] = $userId;
        }

        $total = $db->fetch("SELECT COUNT(*) AS count FROM tasks" . $whereClause, $params)['count'];
        $pending = $db->fetch("SELECT COUNT(*) AS count FROM tasks" . ($whereClause ? $whereClause . " AND" : " WHERE") . " status = 'pending'", $params)['count'];
        $inProgress = $db->fetch("SELECT COUNT(*) AS count FROM tasks" . ($whereClause ? $whereClause . " AND" : " WHERE") . " status = 'in_progress'", $params)['count'];
        $completed = $db->fetch("SELECT COUNT(*) AS count FROM tasks" . ($whereClause ? $whereClause . " AND" : " WHERE") . " status = 'completed'", $params)['count'];
        $overdue = $db->fetch("SELECT COUNT(*) AS count FROM tasks" . ($whereClause ? $whereClause . " AND" : " WHERE") . " status != 'completed' AND due_date < CURDATE()", $params)['count'];

        return [
            'total' => $total,
            'pending' => $pending,
            'in_progress' => $inProgress,
            'completed' => $completed,
            'overdue' => $overdue
        ];
    }
}
