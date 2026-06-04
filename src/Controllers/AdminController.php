<?php
namespace App\Controllers;

use App\Database;
use App\Models\User;
use App\Models\Conversation;
use App\Models\AuditLog;
use App\Helpers\Session;
use App\Helpers\Validator;

/**
 * System Administration and Control Panel Controller
 */
class AdminController {
    
    public function __construct() {
        // Enforce system administration RBAC permissions
        Session::requireRole('Admin');
    }

    /**
     * Get Administration Dashboard Stats & Data Metrics
     */
    public function dashboard() {
        $db = Database::getInstance();
        
        $stats = [];
        $stats['total_employees'] = $db->fetch("SELECT COUNT(*) AS total FROM users")['total'];
        $stats['online_employees'] = $db->fetch("SELECT COUNT(*) AS total FROM users WHERE status = 'online' AND is_active = 1")['total'];
        $stats['messages_today'] = $db->fetch("SELECT COUNT(*) AS total FROM messages WHERE DATE(created_at) = CURDATE()")['total'];
        $stats['active_groups'] = $db->fetch("SELECT COUNT(*) AS total FROM conversations WHERE is_group = 1")['total'];
        
        // Task statistics
        $stats['tasks_pending'] = $db->fetch("SELECT COUNT(*) AS total FROM tasks WHERE status IN ('pending', 'in_progress')")['total'];
        $stats['announcements_count'] = $db->fetch("SELECT COUNT(*) AS total FROM announcements WHERE expires_at IS NULL OR expires_at > NOW()")['total'];

        // Activity charts queries
        // 1. Daily activity (messages per day for last 7 days)
        $stats['daily_activity'] = $db->fetchAll("
            SELECT DATE(created_at) AS date, COUNT(*) AS count 
            FROM messages 
            WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
            GROUP BY DATE(created_at)
            ORDER BY DATE(created_at) ASC
        ");

        // 2. Department activity (messages per department)
        $stats['dept_activity'] = $db->fetchAll("
            SELECT d.name AS label, COUNT(m.id) AS value
            FROM messages m
            JOIN users u ON m.sender_id = u.id
            JOIN departments d ON u.department_id = d.id
            GROUP BY d.id
        ");

        // Users lists
        $employees = $db->fetchAll("
            SELECT u.*, r.name AS role_name, d.name AS department_name
            FROM users u
            JOIN roles r ON u.role_id = r.id
            LEFT JOIN departments d ON u.department_id = d.id
            ORDER BY u.name ASC
        ");

        $departments = $db->fetchAll("
            SELECT d.*, u.name AS manager_name 
            FROM departments d 
            LEFT JOIN users u ON d.manager_id = u.id
            ORDER BY d.name ASC
        ");

        $auditLogs = AuditLog::getLogs(150);

        header('Content-Type: application/json');
        echo json_encode([
            'stats' => $stats,
            'employees' => $employees,
            'departments' => $departments,
            'audit_logs' => $auditLogs
        ]);
        exit();
    }

    /**
     * Create new Employee Account
     */
    public function createEmployee() {
        $input = Validator::getJsonInput();
        
        $empId = Validator::sanitize($input['employee_id'] ?? '');
        $name = Validator::sanitize($input['name'] ?? '');
        $email = Validator::email($input['email'] ?? '');
        $password = $input['password'] ?? '';
        $roleId = intval($input['role_id'] ?? 3); // Default: Employee
        $deptId = !empty($input['department_id']) ? intval($input['department_id']) : null;
        $designation = Validator::sanitize($input['designation'] ?? '');
        $phone = Validator::sanitize($input['phone'] ?? '');

        $errors = Validator::validateRequired($input, ['employee_id', 'name', 'email', 'password', 'role_id']);
        if (!empty($errors)) {
            $this->respondWithError(implode(' ', $errors));
            return;
        }

        if (strlen($password) < 6) {
            $this->respondWithError('Password must be at least 6 characters.');
            return;
        }

        $db = Database::getInstance();

        // Check for duplicates
        if ($db->fetch("SELECT id FROM users WHERE employee_id = :id", ['id' => $empId])) {
            $this->respondWithError('Employee ID is already registered.');
            return;
        }
        if ($db->fetch("SELECT id FROM users WHERE email = :email", ['email' => $email])) {
            $this->respondWithError('Email address is already in use.');
            return;
        }

        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

        $db->beginTransaction();
        try {
            $newUserId = $db->insert('users', [
                'employee_id' => $empId,
                'name' => $name,
                'email' => $email,
                'password' => $hashedPassword,
                'role_id' => $roleId,
                'department_id' => $deptId,
                'designation' => $designation,
                'phone' => $phone,
                'status' => 'offline',
                'is_active' => 1
            ]);

            // Auto-join corresponding department group if applicable
            if ($deptId !== null) {
                $deptConvo = $db->fetch("SELECT id FROM conversations WHERE department_id = :dept_id", ['dept_id' => $deptId]);
                if ($deptConvo) {
                    Conversation::addMember($deptConvo['id'], $newUserId, 0);
                    \App\Models\Message::send($deptConvo['id'], Session::get('user_id'), "📢 Employee $name has joined the department chat.");
                }
            }

            Session::logAudit('user_creation', "Created user account: $name (Employee ID: $empId, DB ID: $newUserId)");
            $db->commit();
            $this->respondWithSuccess(['message' => 'Employee account created successfully!']);
        } catch (\Exception $e) {
            $db->rollBack();
            $this->respondWithError('Failed to create account: ' . $e->getMessage());
        }
    }

    /**
     * Edit Employee Info
     */
    public function editEmployee() {
        $input = Validator::getJsonInput();
        $userId = intval($input['id'] ?? 0);

        if ($userId <= 0) {
            $this->respondWithError('Invalid user target ID.');
            return;
        }

        $name = Validator::sanitize($input['name'] ?? '');
        $email = Validator::email($input['email'] ?? '');
        $roleId = intval($input['role_id'] ?? 3);
        $deptId = !empty($input['department_id']) ? intval($input['department_id']) : null;
        $designation = Validator::sanitize($input['designation'] ?? '');
        $phone = Validator::sanitize($input['phone'] ?? '');

        $errors = Validator::validateRequired($input, ['name', 'email', 'role_id']);
        if (!empty($errors)) {
            $this->respondWithError(implode(' ', $errors));
            return;
        }

        $db = Database::getInstance();
        
        // Fetch current user details
        $oldUser = $db->fetch("SELECT department_id, name FROM users WHERE id = :id", ['id' => $userId]);
        if (!$oldUser) {
            $this->respondWithError('Employee not found.');
            return;
        }

        // Email duplicate check
        if ($db->fetch("SELECT id FROM users WHERE email = :email AND id != :id", ['email' => $email, 'id' => $userId])) {
            $this->respondWithError('Email address is already in use by another user.');
            return;
        }

        $db->beginTransaction();
        try {
            $updateData = [
                'name' => $name,
                'email' => $email,
                'role_id' => $roleId,
                'department_id' => $deptId,
                'designation' => $designation,
                'phone' => $phone
            ];

            // Update password if provided in change request
            if (!empty($input['password'])) {
                if (strlen($input['password']) < 6) {
                    throw new \Exception('Password must be at least 6 characters.');
                }
                $updateData['password'] = password_hash($input['password'], PASSWORD_BCRYPT);
            }

            $db->update('users', $updateData, 'id = :id', ['id' => $userId]);

            // Handle department change - swap chats
            $oldDeptId = $oldUser['department_id'];
            if ($oldDeptId != $deptId) {
                // 1. Remove from old department chat
                if ($oldDeptId !== null) {
                    $oldDeptConvo = $db->fetch("SELECT id FROM conversations WHERE department_id = :dept_id", ['dept_id' => $oldDeptId]);
                    if ($oldDeptConvo) {
                        Conversation::removeMember($oldDeptConvo['id'], $userId);
                        \App\Models\Message::send($oldDeptConvo['id'], Session::get('user_id'), "📢 Employee $name has left the department.");
                    }
                }

                // 2. Add to new department chat
                if ($deptId !== null) {
                    $newDeptConvo = $db->fetch("SELECT id FROM conversations WHERE department_id = :dept_id", ['dept_id' => $deptId]);
                    if ($newDeptConvo) {
                        Conversation::addMember($newDeptConvo['id'], $userId, 0);
                        \App\Models\Message::send($newDeptConvo['id'], Session::get('user_id'), "📢 Employee $name has joined the department chat.");
                    }
                }
            }

            Session::logAudit('user_update', "Updated account profile: $name (ID: $userId)");
            $db->commit();
            $this->respondWithSuccess(['message' => 'Employee account updated successfully!']);
        } catch (\Exception $e) {
            $db->rollBack();
            $this->respondWithError($e->getMessage());
        }
    }

    /**
     * Disable / Enable Employee Account
     */
    public function toggleEmployeeStatus() {
        $input = Validator::getJsonInput();
        $targetUserId = intval($input['id'] ?? 0);
        
        if ($targetUserId === Session::get('user_id')) {
            $this->respondWithError('You cannot disable your own administrator account.');
            return;
        }

        $db = Database::getInstance();
        $user = $db->fetch("SELECT is_active, name FROM users WHERE id = :id", ['id' => $targetUserId]);
        
        if (!$user) {
            $this->respondWithError('Employee not found.');
            return;
        }

        $newActive = $user['is_active'] == 1 ? 0 : 1;
        $db->update('users', ['is_active' => $newActive], 'id = :id', ['id' => $targetUserId]);
        
        $actionStr = $newActive == 1 ? 'activated' : 'disabled';
        Session::logAudit('user_toggle_status', "Account status toggled: " . $user['name'] . " set to $actionStr");

        $this->respondWithSuccess(['message' => "Account has been successfully $actionStr."]);
    }

    /**
     * Create Department and Automatic Group Chat
     */
    public function createDepartment() {
        $input = Validator::getJsonInput();
        $name = Validator::sanitize($input['name'] ?? '');
        $managerId = !empty($input['manager_id']) ? intval($input['manager_id']) : null;

        if (trim($name) === '') {
            $this->respondWithError('Department name is required.');
            return;
        }

        $db = Database::getInstance();
        if ($db->fetch("SELECT id FROM departments WHERE name = :name", ['name' => $name])) {
            $this->respondWithError('A department with this name already exists.');
            return;
        }

        $db->beginTransaction();
        try {
            // 1. Insert Department
            $deptId = $db->insert('departments', [
                'name' => $name,
                'manager_id' => $managerId
            ]);

            // 2. Automatically generate Department Group Chat
            $description = "Official communication channel for the $name department.";
            $convoId = $db->insert('conversations', [
                'name' => $name,
                'is_group' => 1,
                'created_by' => Session::get('user_id'),
                'description' => $description,
                'department_id' => $deptId
            ]);

            // 3. Assign manager as group admin if selected
            if ($managerId !== null) {
                Conversation::addMember($convoId, $managerId, 1);
            }

            Session::logAudit('department_creation', "Created department $name (ID: $deptId) & corresponding group chat");
            $db->commit();
            $this->respondWithSuccess(['message' => 'Department created successfully!']);
        } catch (\Exception $e) {
            $db->rollBack();
            $this->respondWithError('Failed to create department: ' . $e->getMessage());
        }
    }

    /**
     * Edit Department details
     */
    public function editDepartment() {
        $input = Validator::getJsonInput();
        
        $deptId = intval($input['id'] ?? 0);
        $name = Validator::sanitize($input['name'] ?? '');
        $managerId = !empty($input['manager_id']) ? intval($input['manager_id']) : null;

        if ($deptId <= 0 || trim($name) === '') {
            $this->respondWithError('Invalid department parameters.');
            return;
        }

        $db = Database::getInstance();
        
        $oldDept = $db->fetch("SELECT manager_id, name FROM departments WHERE id = :id", ['id' => $deptId]);
        if (!$oldDept) {
            $this->respondWithError('Department not found.');
            return;
        }

        $db->beginTransaction();
        try {
            $db->update('departments', [
                'name' => $name,
                'manager_id' => $managerId
            ], 'id = :id', ['id' => $deptId]);

            // Update conversation details
            $convo = $db->fetch("SELECT id FROM conversations WHERE department_id = :dept_id", ['dept_id' => $deptId]);
            if ($convo) {
                $db->update('conversations', ['name' => $name], 'id = :id', ['id' => $convo['id']]);
                
                // Update Manager roles in conversation members
                $oldManagerId = $oldDept['manager_id'];
                if ($oldManagerId != $managerId) {
                    if ($oldManagerId !== null) {
                        $db->update('conversation_members', ['is_admin' => 0], 'conversation_id = :cid AND user_id = :uid', ['cid' => $convo['id'], 'uid' => $oldManagerId]);
                    }
                    if ($managerId !== null) {
                        $exists = $db->fetch("SELECT user_id FROM conversation_members WHERE conversation_id = :cid AND user_id = :uid", ['cid' => $convo['id'], 'uid' => $managerId]);
                        if ($exists) {
                            $db->update('conversation_members', ['is_admin' => 1], 'conversation_id = :cid AND user_id = :uid', ['cid' => $convo['id'], 'uid' => $managerId]);
                        } else {
                            Conversation::addMember($convo['id'], $managerId, 1);
                        }
                    }
                }
            }

            Session::logAudit('department_update', "Updated department $name (ID: $deptId)");
            $db->commit();
            $this->respondWithSuccess(['message' => 'Department updated successfully!']);
        } catch (\Exception $e) {
            $db->rollBack();
            $this->respondWithError('Failed to update department: ' . $e->getMessage());
        }
    }

    /**
     * Retrieve chronologically formatted Audit Logs (JSON)
     */
    public function getAuditLogs() {
        $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 150;
        $logs = AuditLog::getLogs($limit);
        
        header('Content-Type: application/json');
        echo json_encode($logs);
        exit();
    }

    /**
     * Update General Settings Options
     */
    public function updateSettings() {
        $input = Validator::getJsonInput();
        $db = Database::getInstance();

        $db->beginTransaction();
        try {
            foreach ($input as $key => $value) {
                $sanitizedKey = Validator::sanitize($key);
                $sanitizedValue = Validator::sanitize($value);
                
                // Upsert settings keys
                $db->query("
                    INSERT INTO system_settings (setting_key, setting_value) 
                    VALUES (:key1, :val1) 
                    ON DUPLICATE KEY UPDATE setting_value = :val2
                ", [
                    'key1' => $sanitizedKey,
                    'val1' => $sanitizedValue,
                    'val2' => $sanitizedValue
                ]);
            }
            Session::logAudit('settings_update', "Updated global system configurations");
            $db->commit();
            $this->respondWithSuccess(['message' => 'System settings updated successfully!']);
        } catch (\Exception $e) {
            $db->rollBack();
            $this->respondWithError('Failed to update settings: ' . $e->getMessage());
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
