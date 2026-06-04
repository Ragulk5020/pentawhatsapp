<?php
namespace App\Controllers;

use App\Database;
use App\Models\Task;
use App\Helpers\Session;
use App\Helpers\Validator;

/**
 * Task Management Module Controller
 */
class TaskController {
    
    public function __construct() {
        Session::requireLogin();
    }

    /**
     * Get Tasks for current logged in user
     */
    public function getTasks() {
        $userId = Session::get('user_id');
        $tasks = Task::getUserTasks($userId);
        
        header('Content-Type: application/json');
        echo json_encode($tasks);
        exit();
    }

    /**
     * Create corporate Task (Managers/Admins only)
     */
    public function createTask() {
        $userId = Session::get('user_id');
        $role = Session::get('user_role');

        // Enforce RBAC: Managers and Admins only
        if ($role !== 'Manager' && $role !== 'Admin') {
            $this->respondWithError('Access denied. Only managers or administrators can assign tasks.');
            return;
        }

        $input = Validator::getJsonInput();
        $title = Validator::sanitize($input['title'] ?? '');
        $description = Validator::sanitize($input['description'] ?? '');
        $priority = Validator::sanitize($input['priority'] ?? 'medium');
        $dueDate = Validator::sanitize($input['due_date'] ?? '');
        
        $assigneeIds = [];
        if (!empty($input['assignees'])) {
            $assigneeIds = array_map('intval', (array)$input['assignees']);
        }

        $errors = Validator::validateRequired($input, ['title', 'due_date']);
        if (!empty($errors)) {
            $this->respondWithError(implode(' ', $errors));
            return;
        }

        if (empty($assigneeIds)) {
            $this->respondWithError('At least one employee must be assigned to the task.');
            return;
        }

        $allowedPriorities = ['low', 'medium', 'high', 'critical'];
        if (!in_array($priority, $allowedPriorities)) {
            $priority = 'medium';
        }

        try {
            $taskId = Task::create($title, $description, $priority, $dueDate, $userId, $assigneeIds);
            Session::logAudit('task_create', "Created task: $title (ID: $taskId)");
            $this->respondWithSuccess(['task_id' => $taskId, 'message' => 'Task created and assigned successfully.']);
        } catch (\Exception $e) {
            $this->respondWithError('Error creating task: ' . $e->getMessage());
        }
    }

    /**
     * Update status of assigned task (Pending -> In Progress -> Completed)
     */
    public function updateStatus() {
        $userId = Session::get('user_id');
        $input = Validator::getJsonInput();
        
        $taskId = intval($input['task_id'] ?? 0);
        $status = Validator::sanitize($input['status'] ?? '');

        $allowedStatus = ['pending', 'in_progress', 'completed', 'overdue'];
        if ($taskId <= 0 || !in_array($status, $allowedStatus)) {
            $this->respondWithError('Invalid parameters provided.');
            return;
        }

        if (Task::updateStatus($taskId, $userId, $status)) {
            Session::logAudit('task_status_update', "Updated status of task ID $taskId to $status");
            $this->respondWithSuccess(['message' => 'Task status updated.']);
        } else {
            $this->respondWithError('Unauthorized or unable to update task status.');
        }
    }

    private function respondWithError($error) {
        header('Content-Type: application/json');
        http_response_code(400);
        echo json_encode(['error' => $error]);
        exit();
    }

    private function respondWithSuccess($data) {
        header('Content-Type: application/json');
        echo json_encode($data);
        exit();
    }
}
