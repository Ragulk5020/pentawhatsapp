<?php
namespace App\Controllers;

use App\Database;
use App\Models\Conversation;
use App\Helpers\Session;
use App\Helpers\Validator;
use App\Helpers\FileHelper;

/**
 * Group Chats Management Controller
 */
class GroupController {
    
    public function __construct() {
        Session::requireLogin();
    }

    /**
     * Create custom Group Chat
     */
    public function createGroup() {
        $userId = Session::get('user_id');
        
        $name = Validator::sanitize($_POST['name'] ?? '');
        $description = Validator::sanitize($_POST['description'] ?? '');
        $membersInput = $_POST['members'] ?? ''; // expect comma-separated IDs or array
        
        $memberIds = [];
        if (is_array($membersInput)) {
            $memberIds = array_map('intval', $membersInput);
        } elseif (is_string($membersInput)) {
            $memberIds = array_filter(array_map('intval', explode(',', $membersInput)));
        }

        if (trim($name) === '') {
            $this->respondWithError('Group name is required.');
            return;
        }

        // Add current user to group automatically
        if (!in_array($userId, $memberIds)) {
            $memberIds[] = $userId;
        }

        $groupIconPath = null;
        if (isset($_FILES['group_icon']) && $_FILES['group_icon']['error'] === UPLOAD_ERR_OK) {
            $uploadRes = FileHelper::upload($_FILES['group_icon'], 'groups');
            if ($uploadRes['success']) {
                $groupIconPath = $uploadRes['file_path'];
            } else {
                $this->respondWithError($uploadRes['error']);
                return;
            }
        }

        try {
            $convoId = Conversation::createGroup($name, $description, $userId, $memberIds, null, $groupIconPath);
            Session::logAudit('group_create', "Created group chat: $name (ID: $convoId)");
            $this->respondWithSuccess(['conversation_id' => $convoId, 'message' => 'Group created successfully!']);
        } catch (\Exception $e) {
            $this->respondWithError('Could not create group chat: ' . $e->getMessage());
        }
    }

    /**
     * Add/Remove members to/from group (Group Admins only)
     */
    public function manageMembers() {
        $userId = Session::get('user_id');
        $input = Validator::getJsonInput();
        
        $convoId = intval($input['conversation_id'] ?? 0);
        $targetUserId = intval($input['target_user_id'] ?? 0);
        $action = Validator::sanitize($input['action'] ?? ''); // 'add' or 'remove'

        if ($convoId <= 0 || $targetUserId <= 0) {
            $this->respondWithError('Invalid parameters.');
            return;
        }

        $convo = Conversation::getDetails($convoId);
        if (!$convo || !$convo['is_group']) {
            $this->respondWithError('Group not found.');
            return;
        }

        // Enforce Group Admin check
        if (!Conversation::isAdmin($convoId, $userId)) {
            $this->respondWithError('Unauthorized. Only group administrators can manage members.');
            return;
        }

        if ($action === 'add') {
            if (Conversation::isMember($convoId, $targetUserId)) {
                $this->respondWithError('Employee is already a member.');
                return;
            }
            Conversation::addMember($convoId, $targetUserId);
            
            // Notify members in system log
            $targetName = Database::getInstance()->fetch("SELECT name FROM users WHERE id = :id", ['id' => $targetUserId])['name'];
            \App\Models\Message::send($convoId, $userId, "📢 Added employee $targetName to the group.");
            Session::logAudit('group_member_add', "Added user ID $targetUserId to group $convoId");
            
            $this->respondWithSuccess(['message' => 'Member added successfully.']);
        } elseif ($action === 'remove') {
            if (!Conversation::isMember($convoId, $targetUserId)) {
                $this->respondWithError('Employee is not a member of this group.');
                return;
            }
            
            // Avoid removing self if no other admin
            if ($userId == $targetUserId) {
                $this->respondWithError('You cannot remove yourself. Assign another administrator or delete group.');
                return;
            }

            Conversation::removeMember($convoId, $targetUserId);
            
            // Notify members in system log
            $targetName = Database::getInstance()->fetch("SELECT name FROM users WHERE id = :id", ['id' => $targetUserId])['name'];
            \App\Models\Message::send($convoId, $userId, "📢 Removed employee $targetName from the group.");
            Session::logAudit('group_member_remove', "Removed user ID $targetUserId from group $convoId");
            
            $this->respondWithSuccess(['message' => 'Member removed successfully.']);
        } else {
            $this->respondWithError('Invalid action.');
        }
    }

    /**
     * Fetch Group details and members list
     */
    public function getGroupInfo() {
        $userId = Session::get('user_id');
        $convoId = intval($_GET['id'] ?? 0);

        if (!Conversation::isMember($convoId, $userId)) {
            $this->respondWithError('Access denied.');
            return;
        }

        $info = Conversation::getDetails($convoId);
        if (!$info) {
            $this->respondWithError('Group not found.');
            return;
        }

        $members = Conversation::getMembers($convoId);
        $this->respondWithSuccess([
            'group' => $info,
            'members' => $members
        ]);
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
